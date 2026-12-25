<?php

namespace App\Models\Inventory;

use Config\ERP_Database;
use RuntimeException;

/**
 * InventoryRequestSupplyPlanningModel
 *
 * Inventory-side supply orchestration for the shared ERP Request Center.
 *
 * Ownership:
 * - erp_db remains the stable request envelope and cross-module communication layer.
 * - inventory_db owns supply-plan snapshots, BOM explosion and component readiness.
 * - Procurement receives child purchase requests through the existing request format.
 * - Manufacturing receives MIR handoffs carrying original request references.
 * - Outbound remains the physical dispatch executor.
 *
 * PHP 7.4.33 compatible.
 */
class InventoryRequestSupplyPlanningModel extends InventoryBaseModel
{
    /** @var \mysqli */
    protected $erpDb;

    /** @var array<string, float> */
    protected array $availablePool = array();

    protected $planningBranchId = '';

    /** @var array<int, array> */
    protected array $itemCache = array();

    /** @var array<int, array> */
    protected array $bomCache = array();

    public function __construct()
    {
        parent::__construct();
        $this->erpDb = ERP_Database::connect();
        $this->inventoryTables['request_supply_plans'] = 'inventory_request_supply_plans';
        $this->inventoryTables['request_supply_plan_lines'] = 'inventory_request_supply_plan_lines';
        $this->inventoryTables['request_supply_components'] = 'inventory_request_supply_components';
        $this->inventoryTables['reservations'] = 'inventory_reservations';
        $this->inventoryTables['reservation_items'] = 'inventory_reservation_items';
        $this->inventoryTables['outbound_dispatches'] = 'inventory_outbound_dispatches';
        $this->inventoryTables['outbound_lines'] = 'inventory_outbound_dispatch_lines';
        $this->inventoryTables['outbound_reservation_allocations'] = 'inventory_outbound_reservation_allocations';
        $this->inventoryTables['units'] = 'inventory_units';
    }

    public function schemaStatus(): array
    {
        $tables = array(
            $this->tableName('request_supply_plans'),
            $this->tableName('request_supply_plan_lines'),
            $this->tableName('request_supply_components'),
        );
        $missing = array();
        foreach ($tables as $table) {
            if (!$this->inventoryTableExists($table)) {
                $missing[] = $table;
            }
        }

        return array(
            'ready' => empty($missing),
            'missing_tables' => $missing,
            'schema_version' => 'request_supply_plan_v1',
        );
    }

    public function getRequestCenterSummary(array $context): array
    {
        $brandId = $this->brandId($context);
        $schema = $this->schemaStatus();
        if (!$schema['ready']) {
            return array(
                'supply_action_required' => 0,
                'manufacturing_in_progress' => 0,
                'procurement_components' => 0,
                'blocked_supply' => 0,
                'schema_ready' => false,
            );
        }

        $row = $this->fetchOne(
            "SELECT
                SUM(CASE WHEN plan_status IN ('ready','blocked','handoff_pending','in_progress') THEN 1 ELSE 0 END) AS supply_action_required,
                SUM(CASE WHEN manufacturing_lines > 0 AND plan_status IN ('ready','handoff_pending','in_progress','blocked') THEN 1 ELSE 0 END) AS manufacturing_in_progress,
                SUM(CASE WHEN procurement_component_lines > 0 AND plan_status IN ('ready','handoff_pending','in_progress','blocked') THEN 1 ELSE 0 END) AS procurement_components,
                SUM(CASE WHEN blocked_lines > 0 OR plan_status = 'blocked' THEN 1 ELSE 0 END) AS blocked_supply
             FROM `" . $this->tableName('request_supply_plans') . "`
             WHERE brand_id = ?",
            array($brandId)
        );

        return array(
            'supply_action_required' => (int) ($row['supply_action_required'] ?? 0),
            'manufacturing_in_progress' => (int) ($row['manufacturing_in_progress'] ?? 0),
            'procurement_components' => (int) ($row['procurement_components'] ?? 0),
            'blocked_supply' => (int) ($row['blocked_supply'] ?? 0),
            'schema_ready' => true,
        );
    }

    public function requestIdsForRoute(array $context, string $route): array
    {
        $brandId = $this->brandId($context);
        $route = strtolower(trim($route));
        if ($route === '' || $route === 'all' || !$this->schemaStatus()['ready']) {
            return array();
        }

        $where = "p.brand_id = ?";
        $params = array($brandId);
        if ($route === 'stock') {
            $where .= " AND l.stock_allocation_qty > 0";
        } elseif ($route === 'manufacturing') {
            $where .= " AND (l.production_qty > 0 OR l.fulfillment_route LIKE '%manufacturing%')";
        } elseif ($route === 'procurement') {
            $where .= " AND (l.procurement_handoff_status != 'not_required' OR l.fulfillment_route LIKE '%procurement%')";
        } elseif ($route === 'mixed') {
            $where .= " AND (l.fulfillment_route LIKE 'stock_%' OR l.fulfillment_route LIKE '%_procurement_components')";
        } elseif ($route === 'blocked') {
            $where .= " AND (p.plan_status = 'blocked' OR l.fulfillment_route = 'blocked')";
        } elseif ($route === 'outbound') {
            $where .= " AND l.outbound_status IN ('created','picking','picked','packing','packed','stock_issued','gate_out','dispatched','in_transit','delivered','closed')";
        } else {
            $where .= " AND l.fulfillment_route = ?";
            $params[] = $route;
        }

        $rows = $this->fetchAll(
            "SELECT DISTINCT p.erp_request_id
             FROM `" . $this->tableName('request_supply_plans') . "` p
             INNER JOIN `" . $this->tableName('request_supply_plan_lines') . "` l
                ON l.plan_id = p.id AND l.brand_id = p.brand_id
             WHERE {$where}",
            $params
        );

        return array_values(array_filter(array_map(function ($row) {
            return (int) ($row['erp_request_id'] ?? 0);
        }, $rows)));
    }

    public function enrichRequestRows(array $context, array $rows): array
    {
        if (empty($rows) || !$this->schemaStatus()['ready']) {
            foreach ($rows as $index => $row) {
                $rows[$index]['supply_plan_status'] = 'not_planned';
                $rows[$index]['supply_route'] = 'not_planned';
                $rows[$index]['manufacturing_status'] = 'not_required';
                $rows[$index]['component_procurement_status'] = 'not_required';
                $rows[$index]['outbound_status'] = 'not_started';
                $rows[$index]['supply_next_action'] = 'Check supply';
            }
            return $rows;
        }

        $brandId = $this->brandId($context);
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        if (empty($ids)) {
            return $rows;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), $ids);
        $plans = $this->fetchAll(
            "SELECT p.*,
                    GROUP_CONCAT(DISTINCT l.fulfillment_route ORDER BY l.fulfillment_route SEPARATOR ',') AS routes,
                    MAX(CASE WHEN l.manufacturing_handoff_status IN ('sent','accepted','in_progress','completed') THEN l.manufacturing_handoff_status ELSE '' END) AS manufacturing_status,
                    MAX(CASE WHEN l.procurement_handoff_status IN ('sent','in_progress','completed') THEN l.procurement_handoff_status ELSE '' END) AS procurement_status,
                    MAX(CASE WHEN l.outbound_status NOT IN ('not_started','not_required') THEN l.outbound_status ELSE '' END) AS outbound_status
             FROM `" . $this->tableName('request_supply_plans') . "` p
             LEFT JOIN `" . $this->tableName('request_supply_plan_lines') . "` l
                ON l.plan_id = p.id AND l.brand_id = p.brand_id
             WHERE p.brand_id = ? AND p.erp_request_id IN ({$placeholders})
             GROUP BY p.id",
            $params
        );
        $map = array();
        foreach ($plans as $plan) {
            $map[(int) $plan['erp_request_id']] = $plan;
        }

        foreach ($rows as $index => $row) {
            $requestId = (int) ($row['id'] ?? 0);
            $plan = $map[$requestId] ?? array();
            if (empty($plan)) {
                $rows[$index]['supply_plan_status'] = 'not_planned';
                $rows[$index]['supply_route'] = 'not_planned';
                $rows[$index]['manufacturing_status'] = 'not_required';
                $rows[$index]['component_procurement_status'] = 'not_required';
                $rows[$index]['outbound_status'] = $this->resolveOutboundStatus($brandId, $requestId);
                $rows[$index]['supply_next_action'] = 'Check supply';
                continue;
            }

            $routes = array_filter(explode(',', (string) ($plan['routes'] ?? '')));
            $rows[$index]['supply_plan_id'] = (int) $plan['id'];
            $rows[$index]['supply_plan_no'] = (string) ($plan['plan_no'] ?? '');
            $rows[$index]['supply_plan_status'] = (string) ($plan['plan_status'] ?? 'draft');
            $rows[$index]['supply_route'] = $this->aggregateRoute($routes);
            $rows[$index]['component_readiness_percent'] = (float) ($plan['component_readiness_percent'] ?? 0);
            $rows[$index]['manufacturing_status'] = (string) (($plan['manufacturing_status'] ?? '') ?: ((int) ($plan['manufacturing_lines'] ?? 0) > 0 ? 'pending' : 'not_required'));
            $rows[$index]['component_procurement_status'] = (string) (($plan['procurement_status'] ?? '') ?: ((int) ($plan['procurement_component_lines'] ?? 0) > 0 ? 'pending' : 'not_required'));
            $rows[$index]['outbound_status'] = (string) (($plan['outbound_status'] ?? '') ?: $this->resolveOutboundStatus($brandId, $requestId));
            $rows[$index]['supply_next_action'] = $this->nextActionForPlan($plan, $rows[$index]);
        }

        return $rows;
    }

    public function getPlan(array $context, int $requestId, bool $includeComponents = true): array
    {
        (new InventoryRequestsModel())->findInventoryScopedRequestOrFail($context, $requestId);
        $brandId = $this->brandId($context);
        $schema = $this->schemaStatus();
        if (!$schema['ready']) {
            return array(
                'status' => 'schema_missing',
                'schema' => $schema,
                'plan' => null,
                'lines' => array(),
                'components' => array(),
            );
        }

        $plan = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('request_supply_plans') . "`
             WHERE brand_id = ? AND erp_request_id = ? LIMIT 1",
            array($brandId, $requestId)
        );
        if (empty($plan)) {
            return array(
                'status' => 'not_planned',
                'schema' => $schema,
                'plan' => null,
                'lines' => array(),
                'components' => array(),
            );
        }

        $lines = $this->fetchAll(
            "SELECT * FROM `" . $this->tableName('request_supply_plan_lines') . "`
             WHERE brand_id = ? AND plan_id = ? ORDER BY id ASC",
            array($brandId, (int) $plan['id'])
        );
        $components = array();
        if ($includeComponents) {
            $components = $this->fetchAll(
                "SELECT * FROM `" . $this->tableName('request_supply_components') . "`
                 WHERE brand_id = ? AND plan_id = ? ORDER BY plan_line_id ASC, level_no ASC, id ASC",
                array($brandId, (int) $plan['id'])
            );
        }

        $componentsByLine = array();
        foreach ($components as $component) {
            $lineId = (int) ($component['plan_line_id'] ?? 0);
            if (!isset($componentsByLine[$lineId])) {
                $componentsByLine[$lineId] = array();
            }
            $componentsByLine[$lineId][] = $component;
        }

        $requestItemsById = array();
        $requestBundle = $this->readErpRequest($brandId, $requestId);
        foreach (($requestBundle['items'] ?? array()) as $requestItem) {
            $requestItemsById[(int) ($requestItem['id'] ?? 0)] = $requestItem;
        }

        foreach ($lines as $index => $line) {
            $lineId = (int) ($line['id'] ?? 0);
            $lines[$index]['components'] = $componentsByLine[$lineId] ?? array();

            $requestItemId = (int) ($line['erp_request_item_id'] ?? 0);
            $itemId = (int) ($line['item_id'] ?? 0);
            $warehouseId = (int) ($line['allocation_warehouse_id'] ?? 0);
            $requestItem = $requestItemsById[$requestItemId] ?? array();
            $requiredQty = (float) ($requestItem['approved_qty'] ?? 0);
            if ($requiredQty <= 0) {
                $requiredQty = (float) ($requestItem['requested_qty'] ?? ($line['approved_qty'] ?? $line['requested_qty'] ?? 0));
            }
            $issuedQty = max((float) ($requestItem['issued_qty'] ?? 0), 0);
            $currentOpenDemandQty = max($requiredQty - $issuedQty, 0);
            $reservationTargetQty = min(
                max((float) ($line['stock_allocation_qty'] ?? 0), 0),
                $currentOpenDemandQty
            );

            $openReservedQty = 0.0;
            $linkedOpenQty = 0.0;
            if ($requestItemId > 0 && $itemId > 0 && $warehouseId > 0) {
                $openReservedQty = $this->ownOpenReservationQty($brandId, $requestId, $itemId, $warehouseId);
                $linkedOpenQty = 0.0;
            }
            $unlinkedReservedQty = max($openReservedQty - $linkedOpenQty, 0);
            $dispatchableQty = min($reservationTargetQty, $unlinkedReservedQty);
            $lines[$index]['current_open_demand_qty'] = $currentOpenDemandQty;
            $lines[$index]['reservation_target_qty'] = $reservationTargetQty;
            $lines[$index]['open_reserved_qty'] = $openReservedQty;
            $lines[$index]['outbound_linked_open_qty'] = $linkedOpenQty;
            $lines[$index]['outbound_unlinked_reserved_qty'] = $unlinkedReservedQty;
            $lines[$index]['outbound_dispatchable_qty'] = $dispatchableQty;
            $lines[$index]['outbound_action_status'] = $dispatchableQty > 0.0001
                ? 'ready_to_create'
                : (string) ($line['outbound_status'] ?? 'not_started');
        }

        $plan['snapshot'] = $this->decodeJson((string) ($plan['snapshot_json'] ?? ''));
        $plan['supply_route'] = $this->aggregateRoute(array_column($lines, 'fulfillment_route'));
        $plan['outbound_status'] = $this->resolveOutboundStatus($brandId, $requestId);
        $plan['next_action'] = $this->nextActionForPlan($plan, array('outbound_status' => $plan['outbound_status']));

        return array(
            'status' => 'planned',
            'schema' => $schema,
            'plan' => $plan,
            'lines' => $lines,
            'components' => $components,
        );
    }

    public function generatePlan(array $context, int $requestId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $requestBundle = $this->readErpRequest($brandId, $requestId);
        $request = $requestBundle['request'];
        $requestItems = $requestBundle['items'];

        if (empty($requestItems)) {
            throw new RuntimeException('The request has no active item lines to plan.');
        }
        if (in_array(strtolower((string) ($request['request_status'] ?? '')), array('cancelled','rejected','closed'), true)) {
            throw new RuntimeException('Supply planning is not available for a cancelled, rejected, or closed request.');
        }

        $this->availablePool = array();
        $this->planningBranchId = $branchId;
        $this->itemCache = array();
        $this->bomCache = array();

        $existing = $this->fetchOne(
            "SELECT * FROM `" . $this->tableName('request_supply_plans') . "`
             WHERE brand_id = ? AND erp_request_id = ? LIMIT 1",
            array($brandId, $requestId)
        );
        if (!empty($existing['id'])) {
            $execution = $this->fetchOne(
                "SELECT COUNT(*) AS active_count
                 FROM `" . $this->tableName('request_supply_plan_lines') . "`
                 WHERE brand_id = ? AND plan_id = ?
                   AND (manufacturing_mir_id IS NOT NULL
                        OR procurement_child_request_id IS NOT NULL
                        OR outbound_status NOT IN ('not_started','not_required','ready_to_create'))",
                array($brandId, (int) $existing['id'])
            );
            if ((int) ($execution['active_count'] ?? 0) > 0 || !empty($existing['procurement_child_request_id'])) {
                throw new RuntimeException('Supply execution has already started. Replanning is blocked to protect linked Manufacturing, Procurement, and Outbound records. Create a controlled amendment instead.');
            }
        }

        $planningVersion = max(1, (int) ($existing['planning_version'] ?? 0) + 1);
        $planNo = !empty($existing['plan_no'])
            ? (string) $existing['plan_no']
            : 'SPL-' . str_pad((string) $requestId, 6, '0', STR_PAD_LEFT);

        $this->beginTransaction();
        try {
            if (!empty($existing['id'])) {
                $planId = (int) $existing['id'];
                $this->executeStatement(
                    "DELETE FROM `" . $this->tableName('request_supply_components') . "` WHERE brand_id = ? AND plan_id = ?",
                    array($brandId, $planId)
                );
                $this->executeStatement(
                    "DELETE FROM `" . $this->tableName('request_supply_plan_lines') . "` WHERE brand_id = ? AND plan_id = ?",
                    array($brandId, $planId)
                );
            } else {
                $planId = $this->insertRow($this->tableName('request_supply_plans'), array(
                    'brand_id' => $brandId,
                    'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                    'erp_request_id' => $requestId,
                    'request_no' => (string) ($request['request_no'] ?? ''),
                    'plan_no' => $planNo,
                    'plan_status' => 'draft',
                    'planning_version' => $planningVersion,
                    'generated_by_user_id' => $userId > 0 ? $userId : null,
                    'generated_at' => $this->now(),
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));
                if ($planId <= 0) {
                    throw new RuntimeException('Unable to create the supply plan.');
                }
            }

            $summary = array(
                'item_count' => 0,
                'stock_ready_lines' => 0,
                'manufacturing_lines' => 0,
                'procurement_component_lines' => 0,
                'blocked_lines' => 0,
                'total_component_required_qty' => 0.0,
                'total_component_allocated_qty' => 0.0,
            );
            $lineSnapshots = array();

            foreach ($requestItems as $requestItem) {
                $requestItemId = (int) ($requestItem['id'] ?? 0);
                $itemId = $this->resolveInventoryItemId($brandId, $requestItem);
                if ($requestItemId <= 0 || $itemId <= 0) {
                    $summary['blocked_lines']++;
                    continue;
                }

                $item = $this->getInventoryItem($brandId, $itemId);
                if (empty($item)) {
                    $summary['blocked_lines']++;
                    continue;
                }

                $requestedQty = (float) ($requestItem['requested_qty'] ?? 0);
                $approvedQty = (float) ($requestItem['approved_qty'] ?? 0);
                $requiredQty = $approvedQty > 0 ? $approvedQty : $requestedQty;
                $issuedQty = (float) ($requestItem['issued_qty'] ?? 0);
                $openDemandQty = max($requiredQty - $issuedQty, 0);
                $preferredWarehouseId = (int) ($requestItem['warehouse_id'] ?? 0);
                if ($preferredWarehouseId <= 0) {
                    $preferredWarehouseId = $this->defaultWarehouseId($brandId, $branchId);
                }
                $generalAvailableQty = $this->poolAvailable($brandId, $itemId, $branchId, $preferredWarehouseId);
                $ownReservedQty = $this->ownOpenReservationQty($brandId, $requestId, $itemId, $preferredWarehouseId);
                $availableForRequest = $generalAvailableQty + $ownReservedQty;
                $stockAllocationQty = min($openDemandQty, $availableForRequest);
                $this->consumePool($brandId, $itemId, min($stockAllocationQty, $generalAvailableQty), $branchId, $preferredWarehouseId);
                $shortageQty = max($openDemandQty - $stockAllocationQty, 0);

                $route = 'stock';
                $bom = array();
                $bomStatus = 'not_required';
                $productionQty = 0.0;
                $components = array();
                $manufacturingStatus = 'not_required';
                $procurementStatus = 'not_required';
                $lineNote = '';

                if ($openDemandQty <= 0) {
                    $route = 'fulfilled';
                } elseif ($shortageQty > 0) {
                    $manufacturable = !empty($item['is_manufacturable']) || in_array((string) ($item['supply_policy'] ?? ''), array('make','make_or_buy'), true);
                    $purchasable = !empty($item['is_purchasable']);

                    if ($manufacturable) {
                        $bom = $this->resolveApprovedBom($brandId, $itemId);
                        $bomStatus = (string) ($bom['readiness_status'] ?? 'missing');
                        if (!empty($bom['version_id'])) {
                            $productionQty = $shortageQty;
                            $manufacturingStatus = 'pending';
                            $components = $this->explodeBom(
                                $brandId,
                                $itemId,
                                $productionQty,
                                1,
                                array($itemId),
                                (string) $itemId
                            );
                            $hasProcurement = false;
                            $hasBlocked = false;
                            foreach ($components as $component) {
                                $summary['total_component_required_qty'] += (float) ($component['required_qty'] ?? 0);
                                $summary['total_component_allocated_qty'] += (float) ($component['stock_allocation_qty'] ?? 0);
                                if (($component['fulfillment_action'] ?? '') === 'procure' && (float) ($component['shortage_qty'] ?? 0) > 0) {
                                    $hasProcurement = true;
                                }
                                if (($component['fulfillment_action'] ?? '') === 'blocked') {
                                    $hasBlocked = true;
                                }
                            }
                            if ($hasProcurement) {
                                $procurementStatus = 'pending';
                            }
                            if ($hasBlocked) {
                                $route = 'blocked';
                                $lineNote = 'One or more BOM components have no valid stock, purchase, or manufacturing route.';
                            } else {
                                $route = $stockAllocationQty > 0
                                    ? ($hasProcurement ? 'stock_manufacturing_procurement_components' : 'stock_manufacturing')
                                    : ($hasProcurement ? 'manufacturing_procurement_components' : 'manufacturing');
                            }
                        } elseif ($purchasable && (string) ($item['supply_policy'] ?? '') === 'make_or_buy') {
                            $route = 'blocked';
                            $lineNote = 'No approved BOM is available. Buy fallback requires planner review.';
                        } else {
                            $route = 'blocked';
                            $lineNote = 'No approved and effective BOM is available for the manufacturable shortage.';
                        }
                    } elseif ($purchasable) {
                        $route = $stockAllocationQty > 0 ? 'stock_procurement' : 'procurement';
                        $procurementStatus = 'pending';
                    } else {
                        $route = 'blocked';
                        $lineNote = 'The item shortage is neither manufacturable nor purchasable.';
                    }
                }

                $componentRequiredCount = count($components);
                $componentShortageCount = 0;
                $componentRequiredTotal = 0.0;
                $componentAllocatedTotal = 0.0;
                foreach ($components as $component) {
                    $componentRequiredTotal += (float) ($component['required_qty'] ?? 0);
                    $componentAllocatedTotal += (float) ($component['stock_allocation_qty'] ?? 0);
                    if ((float) ($component['shortage_qty'] ?? 0) > 0) {
                        $componentShortageCount++;
                    }
                }
                $componentReadiness = $componentRequiredTotal > 0
                    ? min(100, ($componentAllocatedTotal / $componentRequiredTotal) * 100)
                    : ($productionQty > 0 ? 100 : 0);

                $lineId = $this->insertRow($this->tableName('request_supply_plan_lines'), array(
                    'plan_id' => $planId,
                    'brand_id' => $brandId,
                    'erp_request_id' => $requestId,
                    'erp_request_item_id' => $requestItemId,
                    'item_id' => $itemId,
                    'item_code' => (string) ($item['item_code'] ?? ($requestItem['item_code'] ?? '')),
                    'item_name' => (string) ($item['item_name'] ?? ($requestItem['item_name'] ?? 'Item')),
                    'requested_qty' => $requestedQty,
                    'approved_qty' => $approvedQty,
                    'open_demand_qty' => $openDemandQty,
                    'available_finished_qty' => $availableForRequest,
                    'stock_allocation_qty' => $stockAllocationQty,
                    'allocation_warehouse_id' => $preferredWarehouseId > 0 ? $preferredWarehouseId : null,
                    'shortage_qty' => $shortageQty,
                    'supply_policy' => (string) ($item['supply_policy'] ?? 'buy'),
                    'is_manufacturable' => !empty($item['is_manufacturable']) ? 1 : 0,
                    'is_purchasable' => !empty($item['is_purchasable']) ? 1 : 0,
                    'fulfillment_route' => $route,
                    'bom_id' => !empty($bom['bom_id']) ? (int) $bom['bom_id'] : null,
                    'bom_version_id' => !empty($bom['version_id']) ? (int) $bom['version_id'] : null,
                    'bom_status' => $bomStatus,
                    'production_qty' => $productionQty,
                    'component_required_count' => $componentRequiredCount,
                    'component_shortage_count' => $componentShortageCount,
                    'component_readiness_percent' => round($componentReadiness, 2),
                    'manufacturing_handoff_status' => $manufacturingStatus,
                    'manufacturing_mir_id' => null,
                    'procurement_handoff_status' => $procurementStatus,
                    'procurement_child_request_id' => null,
                    'outbound_status' => $stockAllocationQty > 0
                        ? ($ownReservedQty + 0.0001 >= $stockAllocationQty ? 'reserved' : 'ready_to_reserve')
                        : 'not_started',
                    'notes' => $lineNote !== '' ? $lineNote : null,
                    'snapshot_json' => $this->encodeJson(array(
                        'request_item' => $requestItem,
                        'inventory_item' => $item,
                        'bom' => $bom,
                    )),
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                ));

                if ($lineId <= 0) {
                    throw new RuntimeException('Unable to save a supply-plan line.');
                }

                $componentIdByPath = array();
                foreach ($components as $component) {
                    $parentPath = (string) ($component['parent_path_key'] ?? '');
                    $parentId = $parentPath !== '' && isset($componentIdByPath[$parentPath]) ? $componentIdByPath[$parentPath] : null;
                    $componentId = $this->insertRow($this->tableName('request_supply_components'), array(
                        'plan_id' => $planId,
                        'plan_line_id' => $lineId,
                        'brand_id' => $brandId,
                        'parent_component_id' => $parentId,
                        'level_no' => (int) ($component['level_no'] ?? 1),
                        'path_key' => (string) ($component['path_key'] ?? ''),
                        'source_bom_id' => !empty($component['source_bom_id']) ? (int) $component['source_bom_id'] : null,
                        'source_bom_version_id' => !empty($component['source_bom_version_id']) ? (int) $component['source_bom_version_id'] : null,
                        'component_item_id' => (int) ($component['component_item_id'] ?? 0),
                        'component_code' => (string) ($component['component_code'] ?? ''),
                        'component_name' => (string) ($component['component_name'] ?? 'Component'),
                        'line_type' => (string) ($component['line_type'] ?? 'component'),
                        'required_qty' => (float) ($component['required_qty'] ?? 0),
                        'available_qty' => (float) ($component['available_qty'] ?? 0),
                        'stock_allocation_qty' => (float) ($component['stock_allocation_qty'] ?? 0),
                        'allocation_warehouse_id' => !empty($component['allocation_warehouse_id']) ? (int) $component['allocation_warehouse_id'] : null,
                        'shortage_qty' => (float) ($component['shortage_qty'] ?? 0),
                        'supply_policy' => (string) ($component['supply_policy'] ?? 'buy'),
                        'is_manufacturable' => !empty($component['is_manufacturable']) ? 1 : 0,
                        'is_purchasable' => !empty($component['is_purchasable']) ? 1 : 0,
                        'fulfillment_action' => (string) ($component['fulfillment_action'] ?? 'stock'),
                        'child_bom_id' => !empty($component['child_bom_id']) ? (int) $component['child_bom_id'] : null,
                        'child_bom_version_id' => !empty($component['child_bom_version_id']) ? (int) $component['child_bom_version_id'] : null,
                        'child_production_qty' => (float) ($component['child_production_qty'] ?? 0),
                        'procurement_required_qty' => (float) ($component['procurement_required_qty'] ?? 0),
                        'component_status' => (string) ($component['component_status'] ?? 'planned'),
                        'snapshot_json' => $this->encodeJson($component),
                        'created_at' => $this->now(),
                        'updated_at' => $this->now(),
                    ));
                    if ($componentId > 0) {
                        $componentIdByPath[(string) ($component['path_key'] ?? '')] = $componentId;
                    }
                }

                $summary['item_count']++;
                if ($stockAllocationQty > 0) {
                    $summary['stock_ready_lines']++;
                }
                if ($productionQty > 0) {
                    $summary['manufacturing_lines']++;
                }
                if ($procurementStatus === 'pending' || in_array($route, array('procurement','stock_procurement'), true)) {
                    $summary['procurement_component_lines']++;
                }
                if ($route === 'blocked') {
                    $summary['blocked_lines']++;
                }

                $lineSnapshots[] = array(
                    'erp_request_item_id' => $requestItemId,
                    'item_id' => $itemId,
                    'route' => $route,
                    'stock_allocation_qty' => $stockAllocationQty,
                    'allocation_warehouse_id' => $preferredWarehouseId > 0 ? $preferredWarehouseId : null,
                    'shortage_qty' => $shortageQty,
                    'production_qty' => $productionQty,
                    'bom_id' => $bom['bom_id'] ?? null,
                    'bom_version_id' => $bom['version_id'] ?? null,
                    'component_readiness_percent' => round($componentReadiness, 2),
                );
            }

            $readiness = $summary['total_component_required_qty'] > 0
                ? min(100, ($summary['total_component_allocated_qty'] / $summary['total_component_required_qty']) * 100)
                : ($summary['manufacturing_lines'] > 0 ? 100 : 0);
            $planStatus = $summary['blocked_lines'] > 0 ? 'blocked' : 'ready';
            if ($summary['item_count'] <= 0) {
                $planStatus = 'blocked';
            }

            $this->updateRows($this->tableName('request_supply_plans'), array(
                'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                'request_no' => (string) ($request['request_no'] ?? ''),
                'plan_status' => $planStatus,
                'planning_version' => $planningVersion,
                'item_count' => $summary['item_count'],
                'stock_ready_lines' => $summary['stock_ready_lines'],
                'manufacturing_lines' => $summary['manufacturing_lines'],
                'procurement_component_lines' => $summary['procurement_component_lines'],
                'blocked_lines' => $summary['blocked_lines'],
                'component_readiness_percent' => round($readiness, 2),
                'procurement_child_request_id' => null,
                'snapshot_json' => $this->encodeJson(array(
                    'request_id' => $requestId,
                    'request_no' => (string) ($request['request_no'] ?? ''),
                    'planning_version' => $planningVersion,
                    'generated_at' => $this->now(),
                    'summary' => $summary,
                    'lines' => $lineSnapshots,
                )),
                'generated_by_user_id' => $userId > 0 ? $userId : null,
                'generated_at' => $this->now(),
                'updated_at' => $this->now(),
            ), array('id' => $planId, 'brand_id' => $brandId));

            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }

        $this->addErpEvent(
            $brandId,
            $requestId,
            'inventory.supply_plan.generated',
            'Supply plan generated',
            'Inventory evaluated finished stock, BOM readiness and component shortages.',
            $userId,
            array('plan_id' => $planId, 'plan_no' => $planNo, 'planning_version' => $planningVersion)
        );

        return $this->getPlan($context, $requestId, true);
    }

    public function reserveFinishedStock(array $context, int $requestId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $bundle = $this->readErpRequest($brandId, $requestId);
        $request = $bundle['request'];
        $this->assertApprovedForExecution($request, 'reserving finished stock');
        $planBundle = $this->getPlan($context, $requestId, false);
        $plan = $planBundle['plan'] ?? array();
        $lines = $planBundle['lines'] ?? array();
        if (empty($plan)) {
            throw new RuntimeException('Generate a supply plan before reserving finished stock.');
        }
        if ((string) ($plan['plan_status'] ?? '') === 'blocked' && (int) ($plan['stock_ready_lines'] ?? 0) <= 0) {
            throw new RuntimeException('The supply plan has no stock-ready quantity to reserve.');
        }

        $requestItems = array();
        foreach (($bundle['items'] ?? array()) as $item) {
            $requestItems[(int) ($item['id'] ?? 0)] = $item;
        }

        $reservationId = 0;
        $reservationNo = 'RSV-SPL-' . (int) ($plan['id'] ?? 0) . '-' . date('YmdHis');
        $totalReservedNow = 0.0;
        $totalTargetQty = 0.0;
        $lineResults = array();

        $this->beginTransaction();
        try {
            foreach ($lines as $line) {
                $requestItemId = (int) ($line['erp_request_item_id'] ?? 0);
                $itemId = (int) ($line['item_id'] ?? 0);
                $requestItem = $requestItems[$requestItemId] ?? array();
                if ($requestItemId <= 0 || $itemId <= 0) {
                    continue;
                }

                $requiredQty = (float) ($requestItem['approved_qty'] ?? 0);
                if ($requiredQty <= 0) {
                    $requiredQty = (float) ($requestItem['requested_qty'] ?? 0);
                }
                $issuedQty = max((float) ($requestItem['issued_qty'] ?? 0), 0);
                $currentOpenDemandQty = max($requiredQty - $issuedQty, 0);
                $targetQty = min(
                    max((float) ($line['stock_allocation_qty'] ?? 0), 0),
                    $currentOpenDemandQty
                );
                if ($targetQty <= 0) {
                    continue;
                }
                $totalTargetQty += $targetQty;
                $warehouseId = (int) ($line['allocation_warehouse_id'] ?? ($requestItem['warehouse_id'] ?? 0));
                $alreadyOpen = $this->ownOpenReservationQty($brandId, $requestId, $itemId, $warehouseId);
                $needed = max($targetQty - $alreadyOpen, 0);
                $allocated = 0.0;

                if ($needed > 0) {
                    $where = array('brand_id = ?', 'item_id = ?', "status = 'active'", 'available_quantity > 0');
                    $params = array($brandId, $itemId);
                    if ($warehouseId > 0) {
                        $where[] = 'warehouse_id = ?';
                        $params[] = $warehouseId;
                    } else$this->requireBranchConstraint($where, $params, $branchId, 'branch_id');
                    $balances = $this->fetchAll(
                        "SELECT * FROM `" . $this->tableName('stock_balances') . "`
                         WHERE " . implode(' AND ', $where) . "
                         ORDER BY available_quantity DESC, quantity_on_hand DESC, id ASC
                         FOR UPDATE",
                        $params
                    );

                    foreach ($balances as $balance) {
                        if ($needed <= 0) {
                            break;
                        }
                        // Re-read availability under the row lock (concurrent reservations must not over-allocate).
                        $available = max((float) ($balance['available_quantity'] ?? 0), 0);
                        if ($available <= 0) {
                            continue;
                        }
                        $reserveQty = min($needed, $available);
                        if ($reservationId <= 0) {
                            $reservationId = $this->insertRow($this->tableName('reservations'), array(
                                'brand_id' => $brandId,
                                'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                                'reservation_no' => $reservationNo,
                                'reservation_date' => $this->today(),
                                'source_module' => 'inventory',
                                'reference_type' => 'erp_request',
                                'reference_id' => $requestId,
                                'reservation_status' => 'active',
                                'reserved_by_user_id' => $userId > 0 ? $userId : null,
                                'remarks' => 'Finished stock reserved from supply plan ' . (string) ($plan['plan_no'] ?? ''),
                                'created_at' => $this->now(),
                                'updated_at' => $this->now(),
                            ));
                            if ($reservationId <= 0) {
                                throw new RuntimeException('Unable to create the supply-plan reservation.');
                            }
                        }
                        $balanceAffected = $this->executeAffectingStatement(
                            "UPDATE `" . $this->tableName('stock_balances') . "`
                             SET reserved_quantity = reserved_quantity + ?,
                                 available_quantity = available_quantity - ?,
                                 last_movement_at = ?,
                                 updated_at = ?
                             WHERE id = ? AND brand_id = ?
                               AND available_quantity >= ? - 0.0001
                               AND status = 'active'",
                            array(
                                $reserveQty,
                                $reserveQty,
                                $this->now(),
                                $this->now(),
                                (int) $balance['id'],
                                $brandId,
                                $reserveQty,
                            )
                        );
                        if ($balanceAffected <= 0) {
                            // Concurrent reservation consumed this balance first.
                            continue;
                        }
                        $this->insertRow($this->tableName('reservation_items'), array(
                            'brand_id' => $brandId,
                            'reservation_id' => $reservationId,
                            'warehouse_id' => (int) ($balance['warehouse_id'] ?? 0),
                            'location_id' => !empty($balance['location_id']) ? (int) $balance['location_id'] : null,
                            'item_id' => $itemId,
                            'batch_id' => !empty($balance['batch_id']) ? (int) $balance['batch_id'] : null,
                            'serial_id' => !empty($balance['serial_id']) ? (int) $balance['serial_id'] : null,
                            'reserved_qty' => $reserveQty,
                            'released_qty' => 0,
                            'consumed_qty' => 0,
                            'created_at' => $this->now(),
                            'updated_at' => $this->now(),
                        ));
                        $unitCost = (float) ($balance['average_cost'] ?? 0);
                        $this->insertRow($this->tableName('stock_ledger'), array(
                            'brand_id' => $brandId,
                            'branch_id' => !empty($balance['branch_id']) ? \App\Services\ERP\FactorBranchId::normalize($balance['branch_id']) : ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null),
                            'warehouse_id' => (int) ($balance['warehouse_id'] ?? 0),
                            'location_id' => !empty($balance['location_id']) ? (int) $balance['location_id'] : null,
                            'item_id' => $itemId,
                            'batch_id' => !empty($balance['batch_id']) ? (int) $balance['batch_id'] : null,
                            'serial_id' => !empty($balance['serial_id']) ? (int) $balance['serial_id'] : null,
                            'movement_date' => $this->now(),
                            'movement_type' => 'reservation',
                            'source_module' => 'inventory',
                            'reference_type' => 'erp_request',
                            'reference_id' => $requestId,
                            'quantity_in' => 0,
                            'quantity_out' => $reserveQty,
                            'balance_after' => (float) ($balance['quantity_on_hand'] ?? 0),
                            'unit_cost' => $unitCost,
                            'total_value' => $reserveQty * $unitCost,
                            'remarks' => 'Finished stock reserved for supply plan ' . (string) ($plan['plan_no'] ?? ''),
                            'created_by_user_id' => $userId > 0 ? $userId : null,
                            'created_at' => $this->now(),
                        ));
                        $needed -= $reserveQty;
                        $allocated += $reserveQty;
                    }
                }

                $openAfter = $alreadyOpen + $allocated;
                $lineStatus = $openAfter + 0.0001 >= $targetQty ? 'reserved' : 'partially_reserved';
                $this->updateRows($this->tableName('request_supply_plan_lines'), array(
                    'outbound_status' => $lineStatus,
                    'updated_at' => $this->now(),
                ), array('id' => (int) $line['id'], 'brand_id' => $brandId));
                $lineResults[] = array(
                    'erp_request_item_id' => $requestItemId,
                    'item_id' => $itemId,
                    'target_qty' => $targetQty,
                    'previously_reserved_qty' => $alreadyOpen,
                    'reserved_now_qty' => $allocated,
                    'open_reserved_qty' => $openAfter,
                    'status' => $lineStatus,
                );
                $totalReservedNow += $allocated;
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }

        foreach ($lineResults as $lineResult) {
            $requestItemId = (int) ($lineResult['erp_request_item_id'] ?? 0);
            $requestItem = $requestItems[$requestItemId] ?? array();
            $required = (float) ($requestItem['approved_qty'] ?? 0);
            if ($required <= 0) {
                $required = (float) ($requestItem['requested_qty'] ?? 0);
            }
            $issued = (float) ($requestItem['issued_qty'] ?? 0);
            $newReservedDisplay = max((float) ($requestItem['reserved_qty'] ?? 0), (float) ($lineResult['open_reserved_qty'] ?? 0));
            $shortage = max($required - $issued - $newReservedDisplay, 0);
            $stmt = $this->erpPrepare(
                "UPDATE erp_request_items
                 SET reserved_qty = ?, shortage_qty = ?, item_status = ?, updated_at = ?
                 WHERE id = ? AND request_id = ? AND brand_id = ?",
                array(
                    $newReservedDisplay,
                    $shortage,
                    $shortage <= 0 ? 'reserved' : ($newReservedDisplay > 0 ? 'partially_reserved' : 'shortage'),
                    $this->now(),
                    $requestItemId,
                    $requestId,
                    $brandId,
                )
            );
            $stmt->close();
        }

        $remainingShortage = 0.0;
        foreach ($lineResults as $lineResult) {
            $remainingShortage += max((float) ($lineResult['target_qty'] ?? 0) - (float) ($lineResult['open_reserved_qty'] ?? 0), 0);
        }
        $headerStatus = $totalTargetQty > 0 ? 'in_progress' : (string) ($request['request_status'] ?? 'approved');
        $fulfillment = $remainingShortage > 0 ? 'partially_fulfilled' : 'in_progress';
        $stmt = $this->erpPrepare(
            "UPDATE erp_requests
             SET request_status = ?, fulfillment_status = ?, updated_by_user_id = ?, updated_at = ?
             WHERE id = ? AND brand_id = ? AND status != 'deleted'",
            array($headerStatus, $fulfillment, $userId > 0 ? $userId : null, $this->now(), $requestId, $brandId)
        );
        $stmt->close();
        $this->addErpEvent(
            $brandId,
            $requestId,
            'inventory.supply_plan.stock_reserved',
            'Finished stock reserved',
            'Finished stock was reserved for the stock-ready portion of the supply plan.',
            $userId,
            array('plan_id' => (int) ($plan['id'] ?? 0), 'reservation_id' => $reservationId, 'reserved_now_qty' => $totalReservedNow, 'lines' => $lineResults)
        );

        return array(
            'request_id' => $requestId,
            'plan_id' => (int) ($plan['id'] ?? 0),
            'reservation_id' => $reservationId,
            'target_qty' => $totalTargetQty,
            'reserved_now_qty' => $totalReservedNow,
            'lines' => $lineResults,
            'plan' => $this->getPlan($context, $requestId, true),
        );
    }

    public function createManufacturingHandoffs(array $context, int $requestId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $bundle = $this->readErpRequest($brandId, $requestId);
        $request = $bundle['request'];
        $this->assertApprovedForExecution($request, 'sending a Manufacturing requirement');
        $planBundle = $this->getPlan($context, $requestId, true);
        $plan = $planBundle['plan'] ?? array();
        $lines = $planBundle['lines'] ?? array();
        if (empty($plan)) {
            throw new RuntimeException('Generate a supply plan before sending a Manufacturing requirement.');
        }
        if ((string) ($plan['plan_status'] ?? '') === 'blocked') {
            throw new RuntimeException('Resolve blocked BOM or component routes before sending to Manufacturing.');
        }

        $requestItemsById = array();
        foreach (($bundle['items'] ?? array()) as $requestItemRow) {
            $requestItemsById[(int) ($requestItemRow['id'] ?? 0)] = $requestItemRow;
        }

        $created = array();
        $existing = array();
        foreach ($lines as $line) {
            $productionQty = (float) ($line['production_qty'] ?? 0);
            if ($productionQty <= 0) {
                continue;
            }
            if (empty($line['bom_version_id']) || (string) ($line['bom_status'] ?? '') !== 'approved') {
                throw new RuntimeException('Every manufactured line requires an approved and effective BOM version.');
            }

            $requestItemId = (int) ($line['erp_request_item_id'] ?? 0);
            $requestItem = $requestItemsById[$requestItemId] ?? array();
            $idempotencyKey = 'inv-mfg:' . $brandId . ':' . $requestId . ':' . $requestItemId . ':v' . (int) ($plan['planning_version'] ?? 1);
            $mir = $this->erpFetchOne(
                "SELECT id, request_status, fulfillment_status, payload_json, correlation_id, trace_id, idempotency_key
                 FROM erp_module_integration_requests
                 WHERE brand_id = ? AND idempotency_key = ? ORDER BY id DESC LIMIT 1",
                array($brandId, $idempotencyKey)
            );
            if (!empty($mir['id'])) {
                $existing[] = array('id' => (int) $mir['id'], 'request_item_id' => $requestItemId, 'status' => (string) ($mir['request_status'] ?? 'pending'));
                $this->updateRows($this->tableName('request_supply_plan_lines'), array(
                    'manufacturing_handoff_status' => (string) ($mir['request_status'] ?? 'sent'),
                    'manufacturing_mir_id' => (int) $mir['id'],
                    'updated_at' => $this->now(),
                ), array('id' => (int) $line['id'], 'brand_id' => $brandId));
                $this->syncManufacturingReadinessLink($brandId, (int) $mir['id'], $plan, $line);
                continue;
            }

            $components = isset($line['components']) && is_array($line['components']) ? $line['components'] : array();
            $payload = array(
                'schema_version' => 'inventory_manufacturing_requirement_v1',
                'contract_revision' => '1.1',
                'source_module' => 'inventory',
                'target_module' => 'manufacturing',
                'request_key' => 'inventory.manufacturing_requirement.requested',
                'original_request' => array(
                    'id' => $requestId,
                    'request_no' => (string) ($request['request_no'] ?? ''),
                    'request_item_id' => $requestItemId,
                    'request_title' => (string) ($request['request_title'] ?? ''),
                    'required_date' => (string) ($request['required_date'] ?? ''),
                    'priority' => (string) ($request['priority'] ?? 'normal'),
                    'department_id' => (int) ($request['department_id'] ?? 0),
                    'requested_by_user_id' => (int) ($request['requested_by_user_id'] ?? 0),
                ),
                'production_requirement' => array(
                    'finished_item_id' => (int) ($line['item_id'] ?? 0),
                    'item_code' => (string) ($line['item_code'] ?? ''),
                    'item_name' => (string) ($line['item_name'] ?? ''),
                    'unit_id' => (int) ($requestItem['unit_id'] ?? 0),
                    'unit_name' => (string) ($requestItem['unit_name'] ?? ''),
                    'approved_or_requested_qty' => (float) ($line['open_demand_qty'] ?? 0),
                    'finished_stock_allocated_qty' => (float) ($line['stock_allocation_qty'] ?? 0),
                    'production_qty' => $productionQty,
                    'bom_id' => (int) ($line['bom_id'] ?? 0),
                    'bom_version_id' => (int) ($line['bom_version_id'] ?? 0),
                    'component_readiness_percent' => (float) ($line['component_readiness_percent'] ?? 0),
                ),
                'destination' => array(
                    'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : \App\Services\ERP\FactorBranchId::normalize($request['branch_id'] ?? 0),
                    'warehouse_id' => (int) ($line['allocation_warehouse_id'] ?? ($requestItem['warehouse_id'] ?? 0)),
                    'warehouse_name' => (string) ($requestItem['warehouse_name'] ?? ''),
                    'delivery_address' => (string) ($requestItem['delivery_address'] ?? ''),
                    'receipt_location_id' => 0,
                ),
                'nested_production_requirements' => array_values(array_map(function ($component) use ($requestId, $requestItemId) {
                    return array(
                        'original_request_id' => $requestId,
                        'original_request_item_id' => $requestItemId,
                        'component_item_id' => (int) ($component['component_item_id'] ?? 0),
                        'component_code' => (string) ($component['component_code'] ?? ''),
                        'component_name' => (string) ($component['component_name'] ?? ''),
                        'production_qty' => (float) ($component['child_production_qty'] ?? 0),
                        'bom_id' => (int) ($component['child_bom_id'] ?? 0),
                        'bom_version_id' => (int) ($component['child_bom_version_id'] ?? 0),
                        'allocation_warehouse_id' => (int) ($component['allocation_warehouse_id'] ?? 0),
                        'supply_policy' => (string) ($component['supply_policy'] ?? 'make'),
                        'is_manufacturable' => !empty($component['is_manufacturable']),
                        'is_purchasable' => !empty($component['is_purchasable']),
                        'level_no' => (int) ($component['level_no'] ?? 1),
                        'path_key' => (string) ($component['path_key'] ?? ''),
                    );
                }, array_values(array_filter($components, function ($component) {
                    return (string) ($component['fulfillment_action'] ?? '') === 'manufacture'
                        && (float) ($component['child_production_qty'] ?? 0) > 0;
                })))),
                'components' => array_values(array_map(function ($component) {
                    return array(
                        'component_item_id' => (int) ($component['component_item_id'] ?? 0),
                        'component_code' => (string) ($component['component_code'] ?? ''),
                        'component_name' => (string) ($component['component_name'] ?? ''),
                        'required_qty' => (float) ($component['required_qty'] ?? 0),
                        'stock_allocation_qty' => (float) ($component['stock_allocation_qty'] ?? 0),
                        'allocation_warehouse_id' => (int) ($component['allocation_warehouse_id'] ?? 0),
                        'shortage_qty' => (float) ($component['shortage_qty'] ?? 0),
                        'procurement_required_qty' => (float) ($component['procurement_required_qty'] ?? 0),
                        'child_production_qty' => (float) ($component['child_production_qty'] ?? 0),
                        'supply_policy' => (string) ($component['supply_policy'] ?? 'buy'),
                        'is_manufacturable' => !empty($component['is_manufacturable']),
                        'is_purchasable' => !empty($component['is_purchasable']),
                        'fulfillment_action' => (string) ($component['fulfillment_action'] ?? 'stock'),
                        'source_bom_id' => (int) ($component['source_bom_id'] ?? 0),
                        'source_bom_version_id' => (int) ($component['source_bom_version_id'] ?? 0),
                        'child_bom_id' => (int) ($component['child_bom_id'] ?? 0),
                        'child_bom_version_id' => (int) ($component['child_bom_version_id'] ?? 0),
                        'level_no' => (int) ($component['level_no'] ?? 1),
                        'path_key' => (string) ($component['path_key'] ?? ''),
                    );
                }, $components)),
                'bom_snapshot' => array(
                    'bom_id' => (int) ($line['bom_id'] ?? 0),
                    'bom_version_id' => (int) ($line['bom_version_id'] ?? 0),
                    'output_item_id' => (int) ($line['item_id'] ?? 0),
                    'production_qty' => $productionQty,
                    'snapshot_source' => 'inventory_supply_plan',
                    'immutable_reference' => true,
                    'generated_at' => $this->now(),
                ),
                'supply_plan' => array(
                    'id' => (int) ($plan['id'] ?? 0),
                    'plan_no' => (string) ($plan['plan_no'] ?? ''),
                    'planning_version' => (int) ($plan['planning_version'] ?? 1),
                ),
                'sent_at' => $this->now(),
            );

            $mirId = $this->erpInsert('erp_module_integration_requests', array(
                'request_id' => $requestId,
                'brand_id' => $brandId,
                'branch_id' => (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
                'source_module' => 'inventory',
                'target_module' => 'manufacturing',
                'request_key' => 'inventory.manufacturing_requirement.requested',
                'reference_type' => 'erp_request_item',
                'reference_id' => $requestItemId,
                'request_status' => 'pending',
                'payload_json' => $this->encodeJson($payload),
                'created_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $this->now(),
                'schema_version' => 'inventory_manufacturing_requirement_v1',
                'erp_request_no' => (string) ($request['request_no'] ?? ''),
                'correlation_id' => (string) (($request['correlation_id'] ?? '') ?: ('REQ-' . $requestId)),
                'trace_id' => 'MFG-' . $requestId . '-' . $requestItemId,
                'idempotency_key' => $idempotencyKey,
                'request_type' => 'manufacturing_requirement',
                'business_object' => 'manufacturing_requirement',
                'source_reference_type' => 'erp_request_item',
                'source_reference_id' => $requestItemId,
                'source_reference_no' => (string) ($request['request_no'] ?? ''),
                'target_reference_type' => 'manufacturing_requirement',
                'approval_status' => 'pending',
                'fulfillment_status' => 'pending',
                'payment_status' => 'not_required',
                'document_status' => 'not_required',
                'attachment_status' => 'not_required',
                'last_event_key' => 'inventory.manufacturing_requirement.requested',
            ));
            if ($mirId <= 0) {
                throw new RuntimeException('Unable to create the Manufacturing handoff.');
            }

            $this->erpInsertRequestLink(
                $requestId,
                $brandId,
                'manufacturing',
                'manufacturing_requirement_handoff',
                $mirId,
                'MFG-HANDOFF-' . $mirId,
                'fulfillment',
                array('mir_id' => $mirId, 'request_item_id' => $requestItemId, 'payload' => $payload)
            );
            $this->updateRows($this->tableName('request_supply_plan_lines'), array(
                'manufacturing_handoff_status' => 'sent',
                'manufacturing_mir_id' => $mirId,
                'updated_at' => $this->now(),
            ), array('id' => (int) $line['id'], 'brand_id' => $brandId));
            $this->syncManufacturingReadinessLink($brandId, $mirId, $plan, $line);
            $created[] = array('id' => $mirId, 'request_item_id' => $requestItemId, 'production_qty' => $productionQty);
        }

        if (empty($created) && empty($existing)) {
            throw new RuntimeException('The current supply plan has no manufacturing requirement to send.');
        }

        $this->updateRows($this->tableName('request_supply_plans'), array(
            'plan_status' => 'handoff_pending',
            'updated_at' => $this->now(),
        ), array('id' => (int) $plan['id'], 'brand_id' => $brandId));

        $this->addErpEvent(
            $brandId,
            $requestId,
            'inventory.manufacturing_requirement.requested',
            'Manufacturing requirement sent',
            count($created) . ' manufacturing handoff(s) created from the supply plan.',
            $userId,
            array('created' => $created, 'existing' => $existing, 'plan_id' => (int) $plan['id'])
        );

        return array(
            'request_id' => $requestId,
            'created' => $created,
            'existing' => $existing,
            'plan' => $this->getPlan($context, $requestId, true),
        );
    }

    /**
     * Keep the future Manufacturing integration register synchronized without
     * making the existing handoff dependent on the readiness patch.
     */
    protected function syncManufacturingReadinessLink(string $brandId, int $mirId, array $plan, array $line): void
    {
        if ($this->brandMissing($brandId) || $mirId <= 0) {
            return;
        }

        try {
            $integration = new InventoryManufacturingIntegrationModel($this->db, $this->erpDb);
            if (!$integration->schemaStatus()['ready']) {
                return;
            }
            $integration->registerHandoff(array(
                'brand_id' => $brandId,
                'inventory_mir_id' => $mirId,
                'erp_request_id' => (int) ($plan['erp_request_id'] ?? 0),
                'erp_request_item_id' => (int) ($line['erp_request_item_id'] ?? 0),
                'supply_plan_id' => (int) ($plan['id'] ?? 0),
                'supply_plan_line_id' => (int) ($line['id'] ?? 0),
            ));
        } catch (\Throwable $e) {
            // Readiness metadata must never break the already-working request flow.
            log_message('warning', 'Unable to synchronize Manufacturing readiness link for MIR #' . $mirId . ': ' . $e->getMessage());
        }
    }

    public function createProcurementShortageRequest(array $context, int $requestId): array
    {
        $this->requireSchema();
        $brandId = $this->brandId($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $bundle = $this->readErpRequest($brandId, $requestId);
        $request = $bundle['request'];
        $this->assertApprovedForExecution($request, 'sending component shortages to Procurement');
        $planBundle = $this->getPlan($context, $requestId, true);
        $plan = $planBundle['plan'] ?? array();
        $lines = $planBundle['lines'] ?? array();
        if (empty($plan)) {
            throw new RuntimeException('Generate a supply plan before sending component shortages to Procurement.');
        }

        $existingChild = $this->erpFetchOne(
            "SELECT id, request_no, request_status FROM erp_requests
             WHERE brand_id = ? AND source_module = 'inventory'
               AND source_reference_type = 'inventory_supply_plan'
               AND source_reference_id = ? AND request_type = 'purchase_request'
               AND status != 'deleted' AND request_status NOT IN ('cancelled','rejected')
             ORDER BY id DESC LIMIT 1",
            array($brandId, (int) $plan['id'])
        );
        if (!empty($existingChild['id'])) {
            return array(
                'already_exists' => true,
                'child_request' => $existingChild,
                'plan' => $this->getPlan($context, $requestId, true),
            );
        }

        $aggregate = array();
        $affectedLineIds = array();
        foreach ($lines as $line) {
            foreach (($line['components'] ?? array()) as $component) {
                if ((string) ($component['fulfillment_action'] ?? '') !== 'procure') {
                    continue;
                }
                $qty = (float) ($component['procurement_required_qty'] ?? ($component['shortage_qty'] ?? 0));
                $itemId = (int) ($component['component_item_id'] ?? 0);
                $warehouseId = (int) ($component['allocation_warehouse_id'] ?? 0);
                if ($itemId <= 0 || $qty <= 0) {
                    continue;
                }
                $aggregateKey = $itemId . ':' . $warehouseId;
                if (!isset($aggregate[$aggregateKey])) {
                    $aggregate[$aggregateKey] = array(
                        'item_id' => $itemId,
                        'warehouse_id' => $warehouseId,
                        'item_code' => (string) ($component['component_code'] ?? ''),
                        'item_name' => (string) ($component['component_name'] ?? 'Component'),
                        'qty' => 0.0,
                        'source_request_item_ids' => array(),
                    );
                }
                $aggregate[$aggregateKey]['qty'] += $qty;
                $aggregate[$aggregateKey]['source_request_item_ids'][] = (int) ($line['erp_request_item_id'] ?? 0);
                $affectedLineIds[(int) $line['id']] = true;
            }

            if (in_array((string) ($line['fulfillment_route'] ?? ''), array('procurement','stock_procurement'), true)
                && (float) ($line['shortage_qty'] ?? 0) > 0) {
                $itemId = (int) ($line['item_id'] ?? 0);
                $warehouseId = (int) ($line['allocation_warehouse_id'] ?? 0);
                if ($itemId > 0) {
                    $aggregateKey = $itemId . ':' . $warehouseId;
                    if (!isset($aggregate[$aggregateKey])) {
                        $aggregate[$aggregateKey] = array(
                            'item_id' => $itemId,
                            'warehouse_id' => $warehouseId,
                            'item_code' => (string) ($line['item_code'] ?? ''),
                            'item_name' => (string) ($line['item_name'] ?? 'Item'),
                            'qty' => 0.0,
                            'source_request_item_ids' => array(),
                        );
                    }
                    $aggregate[$aggregateKey]['qty'] += (float) $line['shortage_qty'];
                    $aggregate[$aggregateKey]['source_request_item_ids'][] = (int) ($line['erp_request_item_id'] ?? 0);
                    $affectedLineIds[(int) $line['id']] = true;
                }
            }
        }
        if (empty($aggregate)) {
            throw new RuntimeException('The current supply plan has no purchasable shortage to send to Procurement.');
        }

        $items = array();
        foreach ($aggregate as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);
            $item = $this->getInventoryItem($brandId, $itemId);
            $items[] = array(
                'item_source_module' => 'inventory',
                'item_reference_type' => 'inventory_item',
                'item_reference_id' => (int) $itemId,
                'item_code' => (string) ($row['item_code'] ?: ($item['item_code'] ?? '')),
                'item_name' => (string) ($row['item_name'] ?: ($item['item_name'] ?? 'Component')),
                'requested_qty' => round((float) $row['qty'], 4),
                'estimated_unit_price' => (float) ($item['standard_cost'] ?? 0),
                'preferred_warehouse_id' => !empty($row['warehouse_id']) ? (int) $row['warehouse_id'] : null,
                'request_item_context' => array(
                    'original_request_id' => $requestId,
                    'original_request_no' => (string) ($request['request_no'] ?? ''),
                    'source_request_item_ids' => array_values(array_unique(array_filter($row['source_request_item_ids']))),
                    'supply_plan_id' => (int) $plan['id'],
                ),
            );
        }

        $requestsModel = new InventoryRequestsModel();
        $created = $requestsModel->createRequest($context, array(
            'request_title' => 'BOM component shortages for ' . (string) ($request['request_no'] ?? ('Request #' . $requestId)),
            'request_description' => 'Purchase missing components required to manufacture items for the original ERP request. The original request remains open until final delivery.',
            'request_type' => 'purchase_request',
            'request_category' => 'manufacturing_component_shortage',
            'source_module' => 'inventory',
            'source_reference_type' => 'inventory_supply_plan',
            'source_reference_id' => (int) $plan['id'],
            'source_reference_no' => (string) ($request['request_no'] ?? ''),
            'target_module' => 'procurement',
            'target_reference_type' => 'procurement_incoming_request',
            'priority' => (string) ($request['priority'] ?? 'normal'),
            'required_date' => (string) ($request['required_date'] ?? ''),
            'department_id' => (int) ($request['department_id'] ?? 0),
            'request_reason' => 'manufacturing_component_shortage',
            'original_request_context' => array(
                'original_request_id' => $requestId,
                'original_request_no' => (string) ($request['request_no'] ?? ''),
                'supply_plan_id' => (int) $plan['id'],
                'supply_plan_no' => (string) ($plan['plan_no'] ?? ''),
            ),
            'items' => $items,
        ));
        $childRequestId = (int) ($created['id'] ?? 0);
        if ($childRequestId <= 0) {
            throw new RuntimeException('Unable to create the Procurement component-shortage request.');
        }

        $childHeader = $this->erpFetchOne(
            "SELECT id, request_no, request_status FROM erp_requests WHERE id = ? AND brand_id = ? LIMIT 1",
            array($childRequestId, $brandId)
        );
        $this->erpInsertRequestLink(
            $requestId,
            $brandId,
            'procurement',
            'child_purchase_request',
            $childRequestId,
            (string) ($childHeader['request_no'] ?? ''),
            'component_shortage',
            array(
                'child_request_id' => $childRequestId,
                'child_request_no' => (string) ($childHeader['request_no'] ?? ''),
                'supply_plan_id' => (int) $plan['id'],
            )
        );

        foreach (array_keys($affectedLineIds) as $lineId) {
            $this->updateRows($this->tableName('request_supply_plan_lines'), array(
                'procurement_handoff_status' => 'sent',
                'procurement_child_request_id' => $childRequestId,
                'updated_at' => $this->now(),
            ), array('id' => (int) $lineId, 'brand_id' => $brandId));
        }
        $this->updateRows($this->tableName('request_supply_plans'), array(
            'procurement_child_request_id' => $childRequestId,
            'plan_status' => 'handoff_pending',
            'updated_at' => $this->now(),
        ), array('id' => (int) $plan['id'], 'brand_id' => $brandId));

        $this->addErpEvent(
            $brandId,
            $requestId,
            'inventory.component_shortage.procurement_requested',
            'Component shortages sent to Procurement',
            'A child purchase request was created for BOM component shortages.',
            $userId,
            array('child_request_id' => $childRequestId, 'child_request_no' => (string) ($childHeader['request_no'] ?? ''), 'plan_id' => (int) $plan['id'])
        );

        return array(
            'already_exists' => false,
            'child_request' => $childHeader,
            'plan' => $this->getPlan($context, $requestId, true),
        );
    }

    public function createOutboundFromRequest(array $context, int $requestId, array $payload): array
    {
        throw new RuntimeException('Physical pick, pack and dispatch have been retired. This request stays available for approval, stock check and supply planning.');
    }

    public function syncExternalStatuses(array $context, int $requestId): array
    {
        (new InventoryRequestsModel())->findInventoryScopedRequestOrFail($context, $requestId);
        $brandId = $this->brandId($context);
        if (!$this->schemaStatus()['ready']) {
            return $this->getPlan($context, $requestId, true);
        }
        $plan = $this->fetchOne(
            "SELECT id FROM `" . $this->tableName('request_supply_plans') . "`
             WHERE brand_id = ? AND erp_request_id = ? LIMIT 1",
            array($brandId, $requestId)
        );
        if (empty($plan['id'])) {
            return $this->getPlan($context, $requestId, true);
        }

        $lines = $this->fetchAll(
            "SELECT id, manufacturing_mir_id, procurement_child_request_id FROM `" . $this->tableName('request_supply_plan_lines') . "`
             WHERE brand_id = ? AND plan_id = ?",
            array($brandId, (int) $plan['id'])
        );
        foreach ($lines as $line) {
            $update = array();
            $mirId = (int) ($line['manufacturing_mir_id'] ?? 0);
            if ($mirId > 0) {
                $mir = $this->erpFetchOne(
                    "SELECT request_status, fulfillment_status FROM erp_module_integration_requests WHERE id = ? AND brand_id = ? LIMIT 1",
                    array($mirId, $brandId)
                );
                if (!empty($mir)) {
                    // Do not fake Manufacturing progress without a consumer callback.
                    $raw = strtolower(trim((string) (($mir['fulfillment_status'] ?? '') ?: ($mir['request_status'] ?? 'pending'))));
                    $accepted = array(
                        'accepted', 'planning', 'waiting_for_materials', 'materials_partially_ready', 'materials_ready',
                        'material_issue_requested', 'additional_material_requested', 'substitution_requested',
                        'in_progress', 'started', 'partially_completed', 'awaiting_inventory_receipt',
                        'production_receipt_requested', 'completed', 'fulfilled', 'closed', 'rejected', 'cancelled', 'failed'
                    );
                    if ($raw === '' || in_array($raw, array('pending', 'sent', 'queued', 'submitted'), true)) {
                        $update['manufacturing_handoff_status'] = 'waiting_for_manufacturing_module';
                    } elseif (in_array($raw, $accepted, true)) {
                        $update['manufacturing_handoff_status'] = $raw;
                    } else {
                        $update['manufacturing_handoff_status'] = 'waiting_for_manufacturing_module';
                    }
                }
            }
            $childId = (int) ($line['procurement_child_request_id'] ?? 0);
            if ($childId > 0) {
                $child = $this->erpFetchOne(
                    "SELECT request_status, fulfillment_status FROM erp_requests WHERE id = ? AND brand_id = ? LIMIT 1",
                    array($childId, $brandId)
                );
                if (!empty($child)) {
                    $update['procurement_handoff_status'] = (string) (($child['fulfillment_status'] ?? '') ?: ($child['request_status'] ?? 'sent'));
                }
            }
            if (!empty($update)) {
                $update['updated_at'] = $this->now();
                $this->updateRows($this->tableName('request_supply_plan_lines'), $update, array('id' => (int) $line['id'], 'brand_id' => $brandId));
            }
        }

        return $this->getPlan($context, $requestId, true);
    }

    protected function explodeBom(string $brandId, int $outputItemId, float $productionQty, int $level, array $pathItemIds, string $pathPrefix): array
    {
        if ($level > 8) {
            return array(array(
                'level_no' => $level,
                'path_key' => $pathPrefix . '/depth-limit',
                'parent_path_key' => $level > 1 ? $pathPrefix : '',
                'component_item_id' => $outputItemId,
                'component_code' => '',
                'component_name' => 'BOM depth limit reached',
                'line_type' => 'component',
                'required_qty' => $productionQty,
                'available_qty' => 0,
                'stock_allocation_qty' => 0,
                'allocation_warehouse_id' => null,
                'shortage_qty' => $productionQty,
                'supply_policy' => 'review',
                'is_manufacturable' => 0,
                'is_purchasable' => 0,
                'fulfillment_action' => 'blocked',
                'child_bom_id' => null,
                'child_bom_version_id' => null,
                'child_production_qty' => 0,
                'procurement_required_qty' => 0,
                'component_status' => 'depth_limit',
            ));
        }

        $bom = $this->resolveApprovedBom($brandId, $outputItemId);
        if (empty($bom['version_id'])) {
            return array();
        }
        $outputQty = max((float) ($bom['output_quantity'] ?? 1), 0.0001);
        $yieldPercent = max((float) ($bom['yield_percent'] ?? 100), 0.0001);
        $versionScrapPercent = max((float) ($bom['scrap_percent'] ?? 0), 0);
        $batchFactor = ($productionQty / $outputQty) * (100 / $yieldPercent) * (1 + ($versionScrapPercent / 100));
        $rows = $this->fetchAll(
            "SELECT l.*, i.item_code, i.sku, i.item_name, i.supply_policy, i.is_manufacturable, i.is_purchasable, i.status AS item_status
             FROM `" . $this->tableName('bom_version_lines') . "` l
             INNER JOIN `" . $this->tableName('items') . "` i
                ON i.id = l.component_item_id AND i.brand_id = l.brand_id
             WHERE l.brand_id = ? AND l.bom_version_id = ?
             ORDER BY l.sequence_no ASC, l.id ASC",
            array($brandId, (int) $bom['version_id'])
        );

        $result = array();
        foreach ($rows as $row) {
            $componentItemId = (int) ($row['component_item_id'] ?? 0);
            if ($componentItemId <= 0) {
                continue;
            }
            $pathKey = $pathPrefix . '/' . $componentItemId . '-' . (int) ($row['id'] ?? 0);
            $lineScrap = max((float) ($row['scrap_percent'] ?? 0), 0);
            $normalizedQty = max((float) ($row['normalized_stock_quantity'] ?? $row['component_quantity'] ?? 0), 0);
            $requiredQty = round($batchFactor * $normalizedQty * (1 + ($lineScrap / 100)), 4);
            $componentWarehouseId = (int) ($row['default_issue_warehouse_id'] ?? 0);
            $availableQty = $this->poolAvailable($brandId, $componentItemId, $this->planningBranchId, $componentWarehouseId);
            $stockAllocationQty = min($requiredQty, $availableQty);
            $this->consumePool($brandId, $componentItemId, $stockAllocationQty, $this->planningBranchId, $componentWarehouseId);
            $shortageQty = max($requiredQty - $stockAllocationQty, 0);
            $supplyPolicy = (string) ($row['supply_policy'] ?? 'buy');
            $manufacturable = !empty($row['is_manufacturable']) || in_array($supplyPolicy, array('make','make_or_buy'), true);
            $purchasable = !empty($row['is_purchasable']);
            $action = $shortageQty > 0 ? 'blocked' : 'stock';
            $childBom = array();
            $childProductionQty = 0.0;
            $procurementQty = 0.0;
            $componentStatus = $shortageQty > 0 ? 'shortage' : 'ready';

            if ($shortageQty > 0) {
                if (in_array($componentItemId, $pathItemIds, true)) {
                    $action = 'blocked';
                    $componentStatus = 'circular_bom';
                } elseif ($manufacturable) {
                    $childBom = $this->resolveApprovedBom($brandId, $componentItemId);
                    if (!empty($childBom['version_id'])) {
                        $action = 'manufacture';
                        $childProductionQty = $shortageQty;
                        $componentStatus = 'child_production_required';
                    } elseif ($purchasable && $supplyPolicy === 'make_or_buy') {
                        $action = 'procure';
                        $procurementQty = $shortageQty;
                        $componentStatus = 'buy_fallback_required';
                    } else {
                        $action = 'blocked';
                        $componentStatus = 'bom_missing';
                    }
                } elseif ($purchasable) {
                    $action = 'procure';
                    $procurementQty = $shortageQty;
                    $componentStatus = 'procurement_required';
                }
            }

            $entry = array(
                'level_no' => $level,
                'path_key' => $pathKey,
                'parent_path_key' => $level > 1 ? $pathPrefix : '',
                'source_bom_id' => (int) ($bom['bom_id'] ?? 0),
                'source_bom_version_id' => (int) ($bom['version_id'] ?? 0),
                'component_item_id' => $componentItemId,
                'component_code' => (string) (($row['item_code'] ?? '') ?: ($row['sku'] ?? '')),
                'component_name' => (string) ($row['item_name'] ?? 'Component'),
                'line_type' => (string) ($row['line_type'] ?? 'component'),
                'required_qty' => $requiredQty,
                'available_qty' => $availableQty,
                'stock_allocation_qty' => $stockAllocationQty,
                'allocation_warehouse_id' => $componentWarehouseId > 0 ? $componentWarehouseId : null,
                'shortage_qty' => $shortageQty,
                'supply_policy' => $supplyPolicy,
                'is_manufacturable' => $manufacturable ? 1 : 0,
                'is_purchasable' => $purchasable ? 1 : 0,
                'fulfillment_action' => $action,
                'child_bom_id' => !empty($childBom['bom_id']) ? (int) $childBom['bom_id'] : null,
                'child_bom_version_id' => !empty($childBom['version_id']) ? (int) $childBom['version_id'] : null,
                'child_production_qty' => $childProductionQty,
                'procurement_required_qty' => $procurementQty,
                'component_status' => $componentStatus,
            );
            $result[] = $entry;

            if ($action === 'manufacture' && $childProductionQty > 0) {
                $childPath = $pathItemIds;
                $childPath[] = $componentItemId;
                $children = $this->explodeBom(
                    $brandId,
                    $componentItemId,
                    $childProductionQty,
                    $level + 1,
                    $childPath,
                    $pathKey
                );
                foreach ($children as $child) {
                    $result[] = $child;
                }
            }
        }

        return $result;
    }

    protected function resolveApprovedBom(string $brandId, int $itemId): array
    {
        if (isset($this->bomCache[$itemId])) {
            return $this->bomCache[$itemId];
        }
        $today = $this->today();
        $row = $this->fetchOne(
            "SELECT b.id AS bom_id, b.bom_code, b.bom_name, b.status AS bom_header_status,
                    v.id AS version_id, v.version_no, v.output_quantity, v.output_uom_id,
                    v.yield_percent, v.scrap_percent, v.effective_from, v.effective_to, v.status AS version_status
             FROM `" . $this->tableName('boms') . "` b
             INNER JOIN `" . $this->tableName('bom_versions') . "` v
                ON v.id = COALESCE(b.current_approved_version_id, (
                    SELECT v2.id FROM `" . $this->tableName('bom_versions') . "` v2
                    WHERE v2.brand_id = b.brand_id AND v2.bom_id = b.id AND v2.status = 'approved'
                      AND (v2.effective_from IS NULL OR v2.effective_from <= ?)
                      AND (v2.effective_to IS NULL OR v2.effective_to >= ?)
                    ORDER BY v2.version_no DESC LIMIT 1
                )) AND v.brand_id = b.brand_id
             WHERE b.brand_id = ? AND b.output_item_id = ? AND b.status = 'active'
               AND v.status = 'approved'
               AND (v.effective_from IS NULL OR v.effective_from <= ?)
               AND (v.effective_to IS NULL OR v.effective_to >= ?)
             ORDER BY v.version_no DESC LIMIT 1",
            array($today, $today, $brandId, $itemId, $today, $today)
        );
        if (!empty($row)) {
            $row['readiness_status'] = 'approved';
            $this->bomCache[$itemId] = $row;
            return $row;
        }

        $status = $this->fetchOne(
            "SELECT b.id AS bom_id, b.status AS bom_header_status,
                    MAX(CASE WHEN v.status = 'approved' THEN 1 ELSE 0 END) AS has_approved,
                    MAX(CASE WHEN v.status = 'under_review' THEN 1 ELSE 0 END) AS has_review,
                    MAX(CASE WHEN v.status = 'draft' THEN 1 ELSE 0 END) AS has_draft
             FROM `" . $this->tableName('boms') . "` b
             LEFT JOIN `" . $this->tableName('bom_versions') . "` v ON v.bom_id = b.id AND v.brand_id = b.brand_id
             WHERE b.brand_id = ? AND b.output_item_id = ?
             GROUP BY b.id ORDER BY b.id DESC LIMIT 1",
            array($brandId, $itemId)
        );
        $readiness = 'missing';
        if (!empty($status['bom_id'])) {
            if ((string) ($status['bom_header_status'] ?? '') !== 'active') {
                $readiness = 'inactive';
            } elseif (!empty($status['has_review'])) {
                $readiness = 'under_review';
            } elseif (!empty($status['has_draft'])) {
                $readiness = 'draft';
            } elseif (!empty($status['has_approved'])) {
                $readiness = 'not_effective';
            }
        }
        $status['readiness_status'] = $readiness;
        $this->bomCache[$itemId] = $status;
        return $status;
    }

    protected function getInventoryItem(string $brandId, int $itemId): array
    {
        if (isset($this->itemCache[$itemId])) {
            return $this->itemCache[$itemId];
        }
        $row = $this->fetchOne(
            "SELECT i.*, u.unit_name, u.unit_short_name
             FROM `" . $this->tableName('items') . "` i
             LEFT JOIN `" . $this->tableName('units') . "` u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             WHERE i.brand_id = ? AND i.id = ? AND i.status = 'active' LIMIT 1",
            array($brandId, $itemId)
        );
        $this->itemCache[$itemId] = $row;
        return $row;
    }

    protected function resolveInventoryItemId(string $brandId, array $requestItem): int
    {
        $id = (int) ($requestItem['item_reference_id'] ?? 0);
        if ($id > 0) {
            $exists = $this->fetchOne(
                "SELECT id FROM `" . $this->tableName('items') . "` WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1",
                array($brandId, $id)
            );
            if (!empty($exists['id'])) {
                return $id;
            }
        }
        $code = trim((string) ($requestItem['item_code'] ?? ''));
        if ($code !== '') {
            $row = $this->fetchOne(
                "SELECT id FROM `" . $this->tableName('items') . "`
                 WHERE brand_id = ? AND status = 'active' AND (item_code = ? OR sku = ?) LIMIT 1",
                array($brandId, $code, $code)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }
        $name = trim((string) ($requestItem['item_name'] ?? ''));
        if ($name !== '') {
            $row = $this->fetchOne(
                "SELECT id FROM `" . $this->tableName('items') . "`
                 WHERE brand_id = ? AND status = 'active' AND item_name = ? LIMIT 1",
                array($brandId, $name)
            );
            return (int) ($row['id'] ?? 0);
        }
        return 0;
    }

    protected function availableForRequest(string $brandId, $branchId, int $requestId, int $itemId, int $warehouseId): float
    {
        $available = $this->poolAvailable($brandId, $itemId, $branchId, $warehouseId);
        $ownReserved = $this->ownOpenReservationQty($brandId, $requestId, $itemId, $warehouseId);
        return max($available + $ownReserved, 0);
    }

    protected function poolKey(string $brandId, int $itemId, $branchId = '', int $warehouseId = 0): string
    {
        return $brandId . ':' . $itemId . ':' . $branchId . ':' . $warehouseId;
    }

    protected function poolAvailable(string $brandId, int $itemId, $branchId = '', int $warehouseId = 0): float
    {
        $key = $this->poolKey($brandId, $itemId, $branchId, $warehouseId);
        if (isset($this->availablePool[$key])) {
            return max((float) $this->availablePool[$key], 0);
        }
        $where = array("brand_id = ?", "item_id = ?", "status = 'active'");
        $params = array($brandId, $itemId);
        if ($warehouseId > 0) {
            $where[] = 'warehouse_id = ?';
            $params[] = $warehouseId;
        } else$this->requireBranchConstraint($where, $params, $branchId, 'branch_id');
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(available_quantity), 0) AS available_qty
             FROM `" . $this->tableName('stock_balances') . "` WHERE " . implode(' AND ', $where),
            $params
        );
        $this->availablePool[$key] = (float) ($row['available_qty'] ?? 0);
        return max((float) $this->availablePool[$key], 0);
    }

    protected function consumePool(string $brandId, int $itemId, float $qty, $branchId = '', int $warehouseId = 0): void
    {
        if ($qty <= 0) {
            return;
        }
        $key = $this->poolKey($brandId, $itemId, $branchId, $warehouseId);
        if (!isset($this->availablePool[$key])) {
            $this->availablePool[$key] = 0.0;
        }
        $this->availablePool[$key] = max((float) $this->availablePool[$key] - $qty, 0);
    }

    protected function ownOpenReservationQty(string $brandId, int $requestId, int $itemId, int $warehouseId = 0): float
    {
        $where = array(
            'r.brand_id = ?',
            "r.reference_type = 'erp_request'",
            'r.reference_id = ?',
            "r.reservation_status IN ('active','partially_consumed')",
            'ri.item_id = ?',
        );
        $params = array($brandId, $requestId, $itemId);
        if ($warehouseId > 0) {
            $where[] = 'ri.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(GREATEST(ri.reserved_qty - ri.released_qty - ri.consumed_qty, 0)), 0) AS open_qty
             FROM `" . $this->tableName('reservations') . "` r
             INNER JOIN `" . $this->tableName('reservation_items') . "` ri
                ON ri.reservation_id = r.id AND ri.brand_id = r.brand_id
             WHERE " . implode(' AND ', $where),
            $params
        );
        return (float) ($row['open_qty'] ?? 0);
    }

    protected function readErpRequest(string $brandId, int $requestId): array
    {
        // Enforce the same Inventory ownership rule used by Request Center mutations.
        $scoped = (new InventoryRequestsModel())->findInventoryScopedRequestOrFail(
            array('brand_id' => $brandId),
            $requestId
        );

        $request = $this->erpFetchOne(
            "SELECT r.*, r.department_label AS department_name,
                    COALESCE(NULLIF(u.display_name,''), u.email, CONCAT('User #', r.requested_by_user_id)) AS requested_by_name
             FROM erp_requests r
             LEFT JOIN " . \App\Services\ERP\FactorSchema::name() . ".users u ON u.id = r.requested_by_user_id
             WHERE r.id = ? AND r.brand_id = ? AND r.status != 'deleted' LIMIT 1",
            array($requestId, $brandId)
        );
        if (empty($request)) {
            throw new RuntimeException('This request does not belong to Inventory.');
        }

        // Prefer display enrichment while preserving scoped ownership fields.
        $request['source_module'] = $scoped['source_module'] ?? ($request['source_module'] ?? null);
        $request['target_module'] = $scoped['target_module'] ?? ($request['target_module'] ?? null);
        $request['request_type'] = $scoped['request_type'] ?? ($request['request_type'] ?? null);

        $items = $this->erpFetchAll(
            "SELECT * FROM erp_request_items
             WHERE request_id = ? AND brand_id = ? AND status != 'deleted'
             ORDER BY line_no ASC, id ASC",
            array($requestId, $brandId)
        );
        return array('request' => $request, 'items' => $items);
    }

    protected function resolveOutboundStatus(string $brandId, int $requestId): string
    {
        if (!$this->inventoryTableExists($this->tableName('outbound_dispatches'))) {
            return 'retired';
        }
        $row = $this->fetchOne(
            "SELECT workflow_stage, dispatch_status FROM `" . $this->tableName('outbound_dispatches') . "`
             WHERE brand_id = ? AND reference_type IN ('internal_request','inventory_request','erp_request')
               AND reference_id = ? AND dispatch_status != 'cancelled'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $requestId)
        );
        return (string) (($row['workflow_stage'] ?? '') ?: ($row['dispatch_status'] ?? 'not_started'));
    }

    protected function defaultWarehouseId(string $brandId, $branchId)
    {
        $params = array($brandId);
        $where = "brand_id = ? AND status = 'active'";
        if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
            $where .= ' AND branch_id = ?';
            $params[] = $branchId;
        }
        $row = $this->fetchOne(
            "SELECT id FROM `" . $this->tableName('warehouses') . "`
             WHERE {$where} ORDER BY is_default DESC, id ASC LIMIT 1",
            $params
        );
        return (int) ($row['id'] ?? 0);
    }

    protected function aggregateRoute(array $routes): string
    {
        $routes = array_values(array_unique(array_filter(array_map('strval', $routes))));
        if (empty($routes)) {
            return 'not_planned';
        }
        if (count($routes) === 1) {
            return $routes[0];
        }
        $joined = implode(',', $routes);
        if (strpos($joined, 'blocked') !== false) {
            return 'mixed_blocked';
        }
        if (strpos($joined, 'manufacturing') !== false && strpos($joined, 'procurement') !== false) {
            return 'manufacturing_procurement_components';
        }
        if (strpos($joined, 'manufacturing') !== false) {
            return 'stock_manufacturing';
        }
        if (strpos($joined, 'procurement') !== false) {
            return 'stock_procurement';
        }
        return 'mixed';
    }

    protected function nextActionForPlan(array $plan, array $row): string
    {
        $outboundStatus = strtolower((string) ($row['outbound_status'] ?? 'not_started'));
        if ((int) ($plan['stock_ready_lines'] ?? 0) > 0) {
            if (in_array($outboundStatus, array('not_started','ready_to_reserve','partially_reserved'), true)) {
                return 'Reserve finished stock';
            }
            if (in_array($outboundStatus, array('reserved','ready_to_create'), true)) {
                return 'Create outbound delivery';
            }
            if (in_array($outboundStatus, array('created','picking','picked','packing','packed','stock_issued','gate_out','dispatched','in_transit'), true)) {
                return 'Open outbound delivery';
            }
        }
        if ((int) ($plan['procurement_component_lines'] ?? 0) > 0 && empty($plan['procurement_child_request_id'])) {
            return 'Send component shortages';
        }
        if ((int) ($plan['manufacturing_lines'] ?? 0) > 0) {
            return 'Send to Manufacturing';
        }
        if ((string) ($plan['plan_status'] ?? '') === 'blocked' || (int) ($plan['blocked_lines'] ?? 0) > 0) {
            return 'Resolve BOM or supply block';
        }
        return 'View fulfilment';
    }

    protected function parentPath(string $path): string
    {
        $parts = explode('/', $path);
        array_pop($parts);
        return implode('/', $parts);
    }

    protected function assertApprovedForExecution(array $request, string $action): void
    {
        $approval = strtolower(trim((string) ($request['approval_status'] ?? '')));
        $status = strtolower(trim((string) ($request['request_status'] ?? '')));
        if ($approval !== 'approved' && !in_array($status, array('approved','shortage','in_progress','partially_fulfilled'), true)) {
            throw new RuntimeException('The original request must be approved before ' . $action . '.');
        }
        if (in_array($status, array('cancelled','rejected','closed','completed'), true)) {
            throw new RuntimeException('Supply execution is not available for a completed, closed, cancelled, or rejected request.');
        }
    }

    protected function brandId(array $context): string
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Inventory brand context is required.');
        }
        return $brandId;
    }

    protected function requireSchema(): void
    {
        $schema = $this->schemaStatus();
        if (!$schema['ready']) {
            throw new RuntimeException('Install the Request Supply Orchestration SQL patch first. Missing: ' . implode(', ', $schema['missing_tables']));
        }
    }

    protected function inventoryTableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    protected function encodeJson(array $value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $encoded !== false ? $encoded : '{}';
    }

    protected function decodeJson(string $value): array
    {
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function erpFetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->erpPrepare($sql, $params);
        if (!$stmt) {
            return array();
        }
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : array();
        $stmt->close();
        return $rows;
    }

    protected function erpFetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->erpFetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    protected function erpInsert(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }
        $columns = array_keys($data);
        $sql = "INSERT INTO `{$table}` (`" . implode('`,`', $columns) . "`) VALUES (" . implode(',', array_fill(0, count($columns), '?')) . ")";
        $stmt = $this->erpPrepare($sql, array_values($data));
        if (!$stmt) {
            return 0;
        }
        $id = (int) $this->erpDb->insert_id;
        $stmt->close();
        return $id;
    }

    protected function erpInsertRequestLink(int $requestId, string $brandId, string $moduleKey, string $referenceType, int $referenceId, string $referenceNo, string $linkType, array $snapshot): int
    {
        return 0;
    }

    protected function addErpEvent(string $brandId, int $requestId, string $key, string $title, string $note, int $userId, array $payload): void
    {
        $this->erpInsert('erp_request_events', array(
            'request_id' => $requestId,
            'brand_id' => $brandId,
            'event_key' => $key,
            'event_title' => $title,
            'event_note' => $note,
            'event_payload_json' => $this->encodeJson($payload),
            'created_by_module' => 'inventory',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'status' => 'active',
            'created_at' => $this->now(),
            'event_label' => $title,
        ));
    }

    protected function erpPrepare(string $sql, array $params = array())
    {
        $stmt = $this->erpDb->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('ERP SQL prepare failed: ' . $this->erpDb->error);
        }
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $bind = array($types);
            foreach ($params as $index => $value) {
                $bind[] = &$params[$index];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
        }
        if (!$stmt->execute()) {
            $message = $stmt->error;
            $stmt->close();
            throw new RuntimeException('ERP SQL execute failed: ' . $message);
        }
        return $stmt;
    }
}
