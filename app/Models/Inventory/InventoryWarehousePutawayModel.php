<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Inventory-owned warehouse hierarchy, putaway and locator service.
 *
 * Stock writes are intentionally delegated to InventoryStockPostingService. This
 * class never inserts or updates stock balances, stock ledgers or stock vouchers.
 * PHP 7.4 compatible.
 */
class InventoryWarehousePutawayModel extends InventoryBaseModel
{
    private const LOCATION_TYPES = array(
        'receiving_staging', 'outbound_staging', 'zone', 'aisle', 'rack', 'shelf', 'bin', 'pallet_position',
        'floor_position', 'bulk_zone', 'yard_position', 'secure_cage',
        'cold_storage', 'qc_hold', 'quarantine'
    );

    private const TASK_STATUSES = array(
        'pending', 'assigned', 'in_progress', 'partially_putaway', 'completed',
        'blocked', 'exception', 'cancelled'
    );

    public function workspace(array $context): array
    {
        $brandId = $this->brandId($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $taskCounts = array(
            'total_tasks' => 0,
            'open_tasks' => 0,
            'completed_tasks' => 0,
            'exception_tasks' => 0,
        );

        $locationCounts = $this->fetchOne(
            "SELECT COUNT(*) AS total_locations,
                    SUM(status = 'active') AS active_locations,
                    SUM(status = 'active' AND is_stock_holding = 1) AS stock_holding_locations,
                    SUM(status = 'active' AND is_receiving_staging = 1) AS receiving_locations,
                    SUM(status = 'active' AND is_outbound_staging = 1) AS outbound_locations
             FROM inventory_warehouse_locations
             WHERE brand_id = ? AND branch_id = ?",
            array($brandId, $branchId)
        );

        return array(
            'summary' => array_merge($locationCounts, $taskCounts),
            'warehouses' => $this->listWarehouses($context),
            'locations' => $this->listLocations($context),
            'location_types' => self::LOCATION_TYPES,
            'task_statuses' => self::TASK_STATUSES,
        );
    }

    public function listWarehouses(array $context): array
    {
        $brandId = $this->brandId($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $rows = $this->fetchAll(
            "SELECT w.*,
                    TRIM(CONCAT(COALESCE(u.first_name, ''), ' ', COALESCE(u.last_name, ''))) AS manager_name,
                    u.email AS manager_email,
                    (SELECT COUNT(*) FROM inventory_warehouse_locations l
                     WHERE l.brand_id = w.brand_id AND l.warehouse_id = w.id AND l.status <> 'archived') AS location_count,
                    COALESCE((SELECT SUM(sb.quantity_on_hand) FROM inventory_stock_balances sb
                              WHERE sb.brand_id = w.brand_id AND sb.warehouse_id = w.id AND sb.status = 'active'), 0) AS on_hand_quantity,
                    COALESCE((SELECT SUM(sb.available_quantity) FROM inventory_stock_balances sb
                              WHERE sb.brand_id = w.brand_id AND sb.warehouse_id = w.id AND sb.status = 'active'), 0) AS available_quantity,
                    COALESCE(ir.receiving_staging_count, 0) AS receiving_staging_count,
                    ir.receiving_location_id,
                    rl.location_code AS receiving_location_code,
                    rl.location_name AS receiving_location_name
             FROM inventory_warehouses w
             LEFT JOIN " . \App\Services\ERP\FactorSchema::name() . ".users u ON u.id = w.manager_user_id
             LEFT JOIN (
                 SELECT brand_id, branch_id, warehouse_id, COUNT(*) AS receiving_staging_count, MIN(id) AS receiving_location_id
                 FROM inventory_warehouse_locations
                 WHERE status = 'active' AND is_receiving_staging = 1
                 GROUP BY brand_id, branch_id, warehouse_id
             ) ir ON ir.brand_id = w.brand_id AND ir.branch_id = w.branch_id AND ir.warehouse_id = w.id
             LEFT JOIN inventory_warehouse_locations rl
               ON rl.id = ir.receiving_location_id
              AND rl.brand_id = w.brand_id
              AND rl.branch_id = w.branch_id
              AND rl.warehouse_id = w.id
             WHERE w.brand_id = ? AND w.branch_id = ? AND w.status <> 'archived'
             ORDER BY w.is_default DESC, w.warehouse_name ASC",
            array($brandId, $branchId)
        );
        $branchName = $this->factorBranchName((int) ($context['user_id'] ?? 0), $branchId);

        foreach ($rows as &$row) {
            $row['branch_code'] = '';
            $row['branch_name'] = $branchName;
            $count = (int) ($row['receiving_staging_count'] ?? 0);
            if ((string) ($row['status'] ?? '') !== 'active') {
                $row['inbound_route_status'] = 'inactive';
                $row['inbound_route_label'] = 'Warehouse inactive';
            } elseif ($count === 1) {
                $row['inbound_route_status'] = 'ready';
                $row['inbound_route_label'] = trim((string) ($row['receiving_location_code'] ?? '') . ' · ' . (string) ($row['receiving_location_name'] ?? ''), ' ·');
            } elseif ($count > 1) {
                $row['inbound_route_status'] = 'ambiguous';
                $row['inbound_route_label'] = $count . ' receiving staging locations';
            } else {
                $row['inbound_route_status'] = 'missing';
                $row['inbound_route_label'] = 'Receiving staging not configured';
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Return branch-controlled inbound routes. A warehouse is operationally ready
     * only when it has exactly one active receiving-staging location.
     */
    public function saveWarehouse(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $contextBranchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($payload['branch_id'] ?? $contextBranchId);
        $name = trim((string) ($payload['warehouse_name'] ?? ''));
        $code = strtoupper(trim((string) ($payload['warehouse_code'] ?? '')));
        $type = trim((string) ($payload['warehouse_type'] ?? 'main'));
        $status = trim((string) ($payload['status'] ?? 'active'));
        $isDefault = !empty($payload['is_default']) ? 1 : 0;

        if ($branchId === '' || $name === '') {
            throw new RuntimeException('Branch and warehouse name are required.');
        }
        if ($contextBranchId === '' || $branchId !== $contextBranchId) {
            throw new RuntimeException('Warehouse changes are restricted to the current branch.');
        }
        $this->assertBranchBelongsToBrand($brandId, $branchId, $userId);
        if ($code === '') {
            $code = $this->makeCode('WH', $name);
        }
        if (!in_array($type, array('main','branch','production','transit','returns','scrap','third_party'), true)) {
            throw new RuntimeException('Warehouse type is invalid.');
        }
        if (!in_array($status, array('active','inactive','archived'), true)) {
            throw new RuntimeException('Warehouse status is invalid.');
        }
        // A default warehouse must be usable for stock operations. Do not
        // allow an inactive/archived default via the Save form; the status
        // toggle already guards this case.
        if ($status !== 'active' && $isDefault === 1) {
            throw new RuntimeException('An inactive or archived warehouse cannot be the default. Select an active replacement first.');
        }

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_warehouses WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
            if (empty($old)) {
                throw new RuntimeException('Warehouse not found in the active brand.');
            }
            if (\App\Services\ERP\FactorBranchId::normalize($old['branch_id'] ?? '') !== $branchId) {
                $dependent = $this->fetchOne(
                    'SELECT COUNT(*) AS cnt FROM inventory_warehouse_locations WHERE brand_id = ? AND warehouse_id = ? AND status <> \'archived\'',
                    array($brandId, $id)
                );
                if ((int) ($dependent['cnt'] ?? 0) > 0) {
                    throw new RuntimeException('A warehouse with locations cannot be moved to another branch.');
                }
            }
            if ($status !== 'active') {
                $this->assertWarehouseCanDeactivate($brandId, $id);
            }
        }

        $data = array(
            'branch_id' => $branchId,
            'warehouse_code' => $code,
            'warehouse_name' => $name,
            'warehouse_type' => $type,
            'manager_user_id' => (int) ($payload['manager_user_id'] ?? 0) ?: null,
            'email' => $this->nullIfEmpty($payload['email'] ?? ''),
            'phone' => $this->nullIfEmpty($payload['phone'] ?? ''),
            'address_line1' => $this->nullIfEmpty($payload['address_line1'] ?? ''),
            'address_line2' => $this->nullIfEmpty($payload['address_line2'] ?? ''),
            'city' => $this->nullIfEmpty($payload['city'] ?? ''),
            'state' => $this->nullIfEmpty($payload['state'] ?? ''),
            'country' => $this->nullIfEmpty($payload['country'] ?? 'India'),
            'pincode' => $this->nullIfEmpty($payload['pincode'] ?? ''),
            'is_default' => $isDefault,
            'status' => $status,
            'updated_by_user_id' => $userId ?: null,
        );

        $this->beginTransaction();
        try {
            $default = $this->fetchOne(
                "SELECT id FROM inventory_warehouses
                 WHERE brand_id = ? AND branch_id = ? AND is_default = 1 AND status = 'active' AND id <> ?
                 LIMIT 1 FOR UPDATE",
                array($brandId, $branchId, $id)
            );
            if ($id <= 0 && empty($default)) {
                $isDefault = 1;
                $data['is_default'] = 1;
            }
            if ($id > 0 && (int) ($old['is_default'] ?? 0) === 1 && $isDefault === 0 && empty($default)) {
                throw new RuntimeException('Each branch must retain one default warehouse. Select another default first.');
            }
            if ($isDefault === 1) {
                $this->executeStatement(
                    'UPDATE inventory_warehouses SET is_default = 0, updated_by_user_id = ? WHERE brand_id = ? AND branch_id = ? AND id <> ?',
                    array($userId ?: null, $brandId, $branchId, $id)
                );
            }

            if ($id > 0) {
                if (!$this->updateRows('inventory_warehouses', $data, array('id' => $id, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update warehouse.');
                }
                $savedId = $id;
                $action = 'inventory.warehouse.updated';
            } else {
                $data['brand_id'] = $brandId;
                $data['created_by_user_id'] = $userId ?: null;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow('inventory_warehouses', $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to create warehouse. The code or default warehouse may already exist.');
                }
                $action = 'inventory.warehouse.created';
            }

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId,
                'action_key' => $action, 'record_table' => 'inventory_warehouses',
                'record_id' => $savedId, 'old_data' => $old, 'new_data' => $data,
            ));
            $restricted = array();
            if ($status === 'active') {
                // Warehouse insert/update already holds the row lock. No nested transaction.
                $restricted = (new InventoryWarehouseSystemLocationService($this->db))->ensureRestrictedInTransaction(
                    array('id'=>$savedId,'brand_id'=>$brandId,'branch_id'=>$branchId), $userId
                );
            }
            $this->commit();
            return array('id' => $savedId, 'is_default' => $isDefault, 'recovery_locations'=>$restricted);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function toggleWarehouse(array $context, int $id): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM inventory_warehouses WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        if (empty($row)) {
            throw new RuntimeException('Warehouse not found.');
        }
        $this->assertContextBranch($context, $row['branch_id'] ?? '');
        $status = (string) ($row['status'] ?? '') === 'active' ? 'inactive' : 'active';
        if ($status !== 'active') {
            $this->assertWarehouseCanDeactivate($brandId, $id);
            if ((int) ($row['is_default'] ?? 0) === 1) {
                throw new RuntimeException('Select a replacement default warehouse before deactivating this warehouse.');
            }
        }
        $this->beginTransaction();
        try {
            $locked = $this->fetchOne('SELECT * FROM inventory_warehouses WHERE id=? AND brand_id=? FOR UPDATE',array($id,$brandId));
            if (!$locked || $locked['status'] !== $row['status']) throw new RuntimeException('Warehouse status changed. Refresh and retry.');
            if (!$this->updateRows('inventory_warehouses', array(
                'status' => $status,
                'updated_by_user_id' => (int) ($context['user_id'] ?? 0) ?: null,
            ), array('id' => $id, 'brand_id' => $brandId))) throw new RuntimeException('Could not update warehouse status.');
            if ($status === 'active') (new InventoryWarehouseSystemLocationService($this->db))->ensureRestrictedInTransaction($locked,(int)($context['user_id'] ?? 0));
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return array('id' => $id, 'status' => $status);
    }

    public function listLocations(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $branchId = $this->assertContextBranch($context, $context['branch_id'] ?? '');
        $filterBranch = \App\Services\ERP\FactorBranchId::normalize($filters['branch_id'] ?? '');
        if ($filterBranch !== '' && $filterBranch !== $branchId) {
            throw new RuntimeException('Locations are restricted to the current branch.');
        }
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $status = trim((string) ($filters['status'] ?? ''));
        $where = array('l.brand_id = ?', "l.status <> 'archived'", 'l.branch_id = ?');
        $params = array($brandId, $branchId);
        if ($warehouseId > 0) {
            $where[] = 'l.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        if ($status !== '' && $status !== 'all') {
            $where[] = 'l.status = ?';
            $params[] = $status;
        }

        $rows = $this->fetchAll(
            "SELECT l.*, w.warehouse_code, w.warehouse_name, w.branch_id AS warehouse_branch_id,
                    p.location_name AS parent_name,
                    p.location_type AS parent_type,
                    (SELECT COUNT(*) FROM inventory_warehouse_locations c
                     WHERE c.parent_id = l.id AND c.brand_id = l.brand_id AND c.status <> 'archived') AS child_count,
                    COALESCE((SELECT SUM(sb.quantity_on_hand) FROM inventory_stock_balances sb
                              WHERE sb.brand_id = l.brand_id AND sb.location_id = l.id AND sb.status = 'active'), 0) AS on_hand_quantity,
                    COALESCE((SELECT SUM(sb.available_quantity) FROM inventory_stock_balances sb
                              WHERE sb.brand_id = l.brand_id AND sb.location_id = l.id AND sb.status = 'active'), 0) AS available_quantity,
                    0 AS open_operation_count,
                    bt.barcode_value AS location_barcode
             FROM inventory_warehouse_locations l
             JOIN inventory_warehouses w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
             LEFT JOIN inventory_warehouse_locations p ON p.id = l.parent_id AND p.brand_id = l.brand_id
             LEFT JOIN inventory_barcode_tags bt ON bt.brand_id = l.brand_id AND bt.location_id = l.id
                  AND bt.tag_type = 'location' AND bt.status = 'active'
             WHERE " . implode(' AND ', $where) . "
             ORDER BY w.warehouse_name, l.parent_id IS NOT NULL, l.location_code",
            $params
        );

        $paths = $this->locationPaths($brandId);
        foreach ($rows as &$row) {
            $id = (int) ($row['id'] ?? 0);
            $capacity = (float) ($row['capacity_quantity'] ?? 0);
            $onHand = (float) ($row['on_hand_quantity'] ?? 0);
            $row['storage_path'] = $paths[$id] ?? (string) ($row['location_name'] ?? '');
            $row['capacity_used_percent'] = $capacity > 0 ? min(100, round(($onHand / $capacity) * 100, 2)) : null;
        }
        unset($row);
        return $rows;
    }

    public function saveLocation(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $parentId = (int) ($payload['parent_id'] ?? 0);
        $name = trim((string) ($payload['location_name'] ?? ''));
        $code = strtoupper(trim((string) ($payload['location_code'] ?? '')));
        $type = trim((string) ($payload['location_type'] ?? ''));
        $status = trim((string) ($payload['status'] ?? 'active'));

        if ($warehouseId <= 0 || $name === '' || $type === '') {
            throw new RuntimeException('Warehouse, location name and location type are required.');
        }
        if (!in_array($type, self::LOCATION_TYPES, true)) {
            throw new RuntimeException('Location type is not configured for putaway.');
        }
        if (in_array($type, array('receiving_staging', 'outbound_staging'), true)) {
            throw new RuntimeException('System staging locations are created automatically with each warehouse.');
        }
        if (!in_array($status, array('active','inactive','blocked','archived'), true)) {
            throw new RuntimeException('Location status is invalid.');
        }
        if ($code === '') {
            $code = $this->makeCode('LOC', $name);
        }

        if (InventoryWarehouseSystemLocationService::isSystemRecoveryCode($code)) throw new RuntimeException('Recovery location codes are reserved for the system.');

        $warehouse = $this->fetchOne(
            "SELECT * FROM inventory_warehouses WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($warehouseId, $brandId)
        );
        if (empty($warehouse)) {
            throw new RuntimeException('Warehouse is inactive, invalid or belongs to another brand.');
        }
        $branchId = $this->assertContextBranch($context, $warehouse['branch_id'] ?? '');
        $this->assertBranchBelongsToBrand($brandId, $branchId, $userId);

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_warehouse_locations WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
            if (empty($old)) {
                throw new RuntimeException('Location not found in the active brand.');
            }
            if ((int) ($old['is_receiving_staging'] ?? 0) === 1 || (int) ($old['is_outbound_staging'] ?? 0) === 1 || InventoryWarehouseSystemLocationService::isSystemRecoveryCode((string) ($old['location_code'] ?? ''))) {
                throw new RuntimeException('System staging and recovery locations cannot be edited through the location master.');
            }
            if ((int) ($old['warehouse_id'] ?? 0) !== $warehouseId) {
                $occupied = $this->locationOccupancy($brandId, $id);
                if ($occupied['on_hand'] > 0 || $occupied['open_operations'] > 0 || $occupied['active_children'] > 0) {
                    throw new RuntimeException('An occupied or parent location cannot be moved to another warehouse.');
                }
            }
            if ($status !== 'active') {
                $this->assertLocationCanDeactivate($brandId, $id, $status === 'archived');
            }
        }

        $parent = array();
        if ($parentId > 0) {
            if ($parentId === $id) {
                throw new RuntimeException('A location cannot be its own parent.');
            }
            $parent = $this->fetchOne(
                "SELECT * FROM inventory_warehouse_locations
                 WHERE id = ? AND brand_id = ? AND warehouse_id = ? AND branch_id = ? AND status = 'active'
                 LIMIT 1",
                array($parentId, $brandId, $warehouseId, $branchId)
            );
            if (empty($parent)) {
                throw new RuntimeException('Parent location must be active and belong to the same warehouse and branch.');
            }
            $this->assertParentChildTypes((string) $parent['location_type'], $type);
            $this->assertNoLocationCycle($brandId, $id, $parentId);
        } else {
            $this->assertRootLocationType($type);
        }

        $defaults = $this->locationFlagDefaults($type);
        $stockHolding = array_key_exists('is_stock_holding', $payload) ? (!empty($payload['is_stock_holding']) ? 1 : 0) : $defaults['is_stock_holding'];
        $receiving = !empty($payload['is_receiving_staging']) || $type === 'receiving_staging' ? 1 : 0;
        $qcHold = !empty($payload['is_qc_hold']) || $type === 'qc_hold' ? 1 : 0;
        $quarantine = !empty($payload['is_quarantine']) || $type === 'quarantine' ? 1 : 0;
        $pickable = array_key_exists('is_pickable', $payload) ? (!empty($payload['is_pickable']) ? 1 : 0) : $defaults['is_pickable'];
        $putawayEnabled = array_key_exists('is_putaway_enabled', $payload) ? (!empty($payload['is_putaway_enabled']) ? 1 : 0) : $defaults['is_putaway_enabled'];
        if (!$stockHolding) {
            $pickable = 0;
            $putawayEnabled = 0;
        }
        if ($receiving || $qcHold || $quarantine) {
            $stockHolding = 1;
            $pickable = 0;
            $putawayEnabled = 0;
        }

        if ($receiving === 1 && $status === 'active') {
            $otherReceiving = $this->fetchOne(
                "SELECT id, location_code, location_name
                 FROM inventory_warehouse_locations
                 WHERE brand_id = ? AND warehouse_id = ? AND status = 'active'
                   AND is_receiving_staging = 1 AND id <> ?
                 ORDER BY id ASC LIMIT 1",
                array($brandId, $warehouseId, $id)
            );
            if (!empty($otherReceiving)) {
                $label = trim((string) ($otherReceiving['location_code'] ?? '') . ' · ' . (string) ($otherReceiving['location_name'] ?? ''), ' ·');
                throw new RuntimeException('This warehouse already has an active receiving-staging location' . ($label !== '' ? ': ' . $label : '') . '. Edit that route instead of creating a second one.');
            }
        }

        $capacityType = trim((string) ($payload['capacity_type'] ?? ''));
        if ($capacityType !== '' && !in_array($capacityType, array('quantity','weight','volume','area','pallets'), true)) {
            throw new RuntimeException('Capacity type is invalid.');
        }

        $data = array(
            'branch_id' => $branchId,
            'warehouse_id' => $warehouseId,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'location_type' => $type,
            'location_code' => $code,
            'location_name' => $name,
            'is_stock_holding' => $stockHolding,
            'is_receiving_staging' => $receiving,
            'is_qc_hold' => $qcHold,
            'is_quarantine' => $quarantine,
            'is_pickable' => $pickable,
            'is_putaway_enabled' => $putawayEnabled,
            'zone_name' => $this->nullIfEmpty($payload['zone_name'] ?? ''),
            'rack_name' => $this->nullIfEmpty($payload['rack_name'] ?? ''),
            'bin_name' => $this->nullIfEmpty($payload['bin_name'] ?? ''),
            'capacity_qty' => $this->numeric($payload['capacity_quantity'] ?? ($payload['capacity_qty'] ?? 0)),
            'capacity_type' => $capacityType !== '' ? $capacityType : null,
            'capacity_quantity' => $this->nullableNumber($payload['capacity_quantity'] ?? null),
            'capacity_weight' => $this->nullableNumber($payload['capacity_weight'] ?? null),
            'capacity_volume' => $this->nullableNumber($payload['capacity_volume'] ?? null),
            'capacity_area' => $this->nullableNumber($payload['capacity_area'] ?? null),
            'capacity_pallets' => $this->nullableInt($payload['capacity_pallets'] ?? null),
            'secure_storage' => !empty($payload['secure_storage']) || $type === 'secure_cage' ? 1 : 0,
            'cold_storage' => !empty($payload['cold_storage']) || $type === 'cold_storage' ? 1 : 0,
            'hazardous_storage' => !empty($payload['hazardous_storage']) ? 1 : 0,
            'status' => $status,
            'updated_by_user_id' => $userId ?: null,
        );

        $this->beginTransaction();
        try {
            if ($id > 0) {
                if (!$this->updateRows('inventory_warehouse_locations', $data, array('id' => $id, 'brand_id' => $brandId))) {
                    throw new RuntimeException('Unable to update location.');
                }
                $savedId = $id;
                $action = 'inventory.location.updated';
            } else {
                $data['brand_id'] = $brandId;
                $data['created_by_user_id'] = $userId ?: null;
                $data['created_at'] = $this->now();
                $savedId = $this->insertRow('inventory_warehouse_locations', $data);
                if ($savedId <= 0) {
                    throw new RuntimeException('Unable to create location. Check the location code inside this warehouse.');
                }
                $action = 'inventory.location.created';
            }

            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId,
                'action_key' => $action, 'record_table' => 'inventory_warehouse_locations',
                'record_id' => $savedId, 'old_data' => $old, 'new_data' => $data,
            ));
            $this->commit();
            return array('id' => $savedId, 'storage_path' => $this->locationPaths($brandId)[$savedId] ?? $name);
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function toggleLocation(array $context, int $id): array
    {
        $brandId = $this->brandId($context);
        $row = $this->fetchOne('SELECT * FROM inventory_warehouse_locations WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
        if (empty($row)) {
            throw new RuntimeException('Location not found.');
        }
        $this->assertContextBranch($context, $row['branch_id'] ?? '');
        if ((int) ($row['is_receiving_staging'] ?? 0) === 1 || (int) ($row['is_outbound_staging'] ?? 0) === 1 || InventoryWarehouseSystemLocationService::isSystemRecoveryCode((string) ($row['location_code'] ?? ''))) {
            throw new RuntimeException('System staging and recovery locations cannot be toggled independently.');
        }
        $status = (string) ($row['status'] ?? '') === 'active' ? 'inactive' : 'active';
        if ($status !== 'active') {
            $this->assertLocationCanDeactivate($brandId, $id, false);
        } elseif ((int) ($row['is_receiving_staging'] ?? 0) === 1) {
            $otherReceiving = $this->fetchOne(
                "SELECT id, location_code, location_name
                 FROM inventory_warehouse_locations
                 WHERE brand_id = ? AND warehouse_id = ? AND status = 'active'
                   AND is_receiving_staging = 1 AND id <> ?
                 ORDER BY id ASC LIMIT 1",
                array($brandId, (int) ($row['warehouse_id'] ?? 0), $id)
            );
            if (!empty($otherReceiving)) {
                $label = trim((string) ($otherReceiving['location_code'] ?? '') . ' · ' . (string) ($otherReceiving['location_name'] ?? ''), ' ·');
                throw new RuntimeException('This warehouse already has an active receiving-staging location' . ($label !== '' ? ': ' . $label : '') . '. Keep exactly one active receiving route.');
            }
        }
        $this->updateRows('inventory_warehouse_locations', array(
            'status' => $status,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0) ?: null,
        ), array('id' => $id, 'brand_id' => $brandId));
        return array('id' => $id, 'status' => $status);
    }

    public function generateLocationBarcode(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $locationId = (int) ($payload['location_id'] ?? 0);
        $location = $this->fetchOne(
            "SELECT l.*, w.warehouse_code FROM inventory_warehouse_locations l
             JOIN inventory_warehouses w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
             WHERE l.id = ? AND l.brand_id = ? AND l.status <> 'archived' LIMIT 1",
            array($locationId, $brandId)
        );
        if (empty($location)) {
            throw new RuntimeException('Location not found.');
        }
        $this->assertContextBranch($context, $location['branch_id'] ?? '');
        $existing = $this->fetchOne(
            "SELECT * FROM inventory_barcode_tags
             WHERE brand_id = ? AND tag_type = 'location' AND location_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $locationId)
        );
        if (!empty($existing)) {
            return $existing;
        }
        $value = strtoupper(trim((string) ($payload['barcode_value'] ?? '')));
        if ($value === '') {
            $value = preg_replace('/[^A-Z0-9-]+/', '-', 'LOC-' . $location['warehouse_code'] . '-' . $location['location_code']);
        }
        $id = $this->insertRow('inventory_barcode_tags', array(
            'brand_id' => $brandId,
            'barcode_value' => $value,
            'tag_type' => 'location',
            'warehouse_id' => (int) $location['warehouse_id'],
            'location_id' => $locationId,
            'label_template' => 'inventory_location_v1',
            'status' => 'active',
            'created_by_user_id' => (int) ($context['user_id'] ?? 0) ?: null,
            'created_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new RuntimeException('Unable to create location barcode. The value may already exist.');
        }
        return array('id' => $id, 'barcode_value' => $value, 'location_id' => $locationId);
    }

    public function itemLocator(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $locationType = trim((string) ($filters['location_type'] ?? ''));
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $contextBranchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $where = array('sb.brand_id = ?', "sb.status = 'active'", 'sb.quantity_on_hand <> 0', 'sb.branch_id = ?');
        $params = array($brandId, $contextBranchId);
        if ($warehouseId > 0) {
            $where[] = 'sb.warehouse_id = ?';
            $params[] = $warehouseId;
        }
        if ($locationType !== '') {
            $where[] = 'l.location_type = ?';
            $params[] = $locationType;
        }
        $rows = $this->fetchAll(
            "SELECT sb.id AS balance_id, sb.branch_id, sb.warehouse_id, sb.location_id,
                    sb.item_id, sb.batch_id, sb.serial_id, sb.quantity_on_hand,
                    sb.reserved_quantity, sb.available_quantity, sb.last_movement_at,
                    i.item_code, i.sku, i.item_name, i.barcode_value AS item_barcode,
                    w.warehouse_code, w.warehouse_name, l.location_code, l.location_name,
                    l.location_type, l.capacity_quantity, l.capacity_weight, l.capacity_volume,
                    l.capacity_area, l.capacity_pallets, l.status AS location_status,
                    b.batch_no, b.expiry_date, b.status AS batch_status,
                    s.serial_no, s.current_status AS serial_status,
                    '' AS branch_name,
                    (SELECT GROUP_CONCAT(DISTINCT bt.barcode_value ORDER BY bt.id SEPARATOR ', ')
                     FROM inventory_barcode_tags bt
                     WHERE bt.brand_id = sb.brand_id AND bt.status = 'active'
                       AND (bt.item_id = sb.item_id OR bt.batch_id = sb.batch_id OR bt.serial_id = sb.serial_id OR bt.location_id = sb.location_id)) AS barcode_values,
                    (SELECT GROUP_CONCAT(DISTINCT rt.rfid_value ORDER BY rt.id SEPARATOR ', ')
                     FROM inventory_rfid_tags rt
                     WHERE rt.brand_id = sb.brand_id AND rt.status = 'active'
                       AND (rt.item_id = sb.item_id OR rt.batch_id = sb.batch_id OR rt.serial_id = sb.serial_id OR rt.location_id = sb.location_id)) AS rfid_values,
                    (SELECT CONCAT(COALESCE(sl.reference_type, ''), ':', COALESCE(sl.reference_id, ''))
                     FROM inventory_stock_ledger sl
                     WHERE sl.brand_id = sb.brand_id AND sl.warehouse_id = sb.warehouse_id
                       AND sl.location_id = sb.location_id AND sl.item_id = sb.item_id
                     ORDER BY sl.movement_date DESC, sl.id DESC LIMIT 1) AS linked_reference
             FROM inventory_stock_balances sb
             JOIN inventory_items i ON i.id = sb.item_id AND i.brand_id = sb.brand_id
             JOIN inventory_warehouses w ON w.id = sb.warehouse_id AND w.brand_id = sb.brand_id
             LEFT JOIN inventory_warehouse_locations l ON l.id = sb.location_id AND l.brand_id = sb.brand_id
             LEFT JOIN inventory_batches b ON b.id = sb.batch_id AND b.brand_id = sb.brand_id
             LEFT JOIN inventory_serial_numbers s ON s.id = sb.serial_id AND s.brand_id = sb.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY i.item_name, w.warehouse_name, l.location_code LIMIT 2000",
            $params
        );
        $paths = $this->locationPaths($brandId);
        $usedByLocation = array();
        foreach ($rows as $row) {
            $locationId = (int) ($row['location_id'] ?? 0);
            $usedByLocation[$locationId] = ($usedByLocation[$locationId] ?? 0) + (float) ($row['quantity_on_hand'] ?? 0);
        }
        $matches = array();
        foreach ($rows as $row) {
            $path = $paths[(int) ($row['location_id'] ?? 0)] ?? (string) ($row['warehouse_name'] ?? '');
            $haystack = strtolower(implode(' ', array(
                $row['item_code'] ?? '', $row['sku'] ?? '', $row['item_name'] ?? '',
                $row['item_barcode'] ?? '', $row['barcode_values'] ?? '', $row['rfid_values'] ?? '',
                $row['serial_no'] ?? '', $row['batch_no'] ?? '', $row['warehouse_code'] ?? '',
                $row['warehouse_name'] ?? '', $row['location_code'] ?? '', $row['location_name'] ?? '', $path,
            )));
            if ($search !== '' && strpos($haystack, $search) === false) {
                continue;
            }
            $onHand = (float) ($row['quantity_on_hand'] ?? 0);
            $reserved = (float) ($row['reserved_quantity'] ?? 0);
            $available = (float) ($row['available_quantity'] ?? 0);
            $capacity = (float) ($row['capacity_quantity'] ?? 0);
            $row['storage_path'] = $path;
            $row['stock_status'] = $available <= 0 ? 'unavailable' : ($reserved > 0 ? 'partially_reserved' : 'available');
            $row['capacity_used_percent'] = $capacity > 0
                ? min(100, round((($usedByLocation[(int) ($row['location_id'] ?? 0)] ?? $onHand) / $capacity) * 100, 2))
                : null;
            $matches[] = $row;
        }
        return array('rows' => $matches, 'count' => count($matches));
    }
    private function assertBranchBelongsToBrand(string $brandId, $branchId, int $userId): void
    {
        $this->assertFactorBranch($userId, $brandId, $branchId);
    }

    private function assertContextBranch(array $context, $rowBranchId)
    {
        $contextBranchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $rowBranchId = $this->requireFactorBranch($rowBranchId);
        if ($rowBranchId !== $contextBranchId) {
            throw new RuntimeException('This record belongs to another branch.');
        }
        return $contextBranchId;
    }

    private function factorBranchName(int $userId, $branchId)
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($userId <= 0 || $branchId === '') {
            return '';
        }
        $result = (new \App\Services\ERP\ErpOrganizationService())->getBranch($userId, $branchId);
        if (empty($result['ok'])) {
            return '';
        }
        return (string) ($result['data']['branch_name'] ?? '');
    }

    private function assertWarehouseCanDeactivate(string $brandId, int $warehouseId): void
    {
        $stock = $this->fetchOne(
            "SELECT COALESCE(SUM(quantity_on_hand),0) qty FROM inventory_stock_balances
             WHERE brand_id = ? AND warehouse_id = ? AND status = 'active'",
            array($brandId, $warehouseId)
        );
        if ((float) ($stock['qty'] ?? 0) <> 0.0) {
            throw new RuntimeException('Warehouse with stock cannot be deactivated or archived.');
        }
    }

    private function assertLocationCanDeactivate(string $brandId, int $locationId, bool $archive): void
    {
        $occupancy = $this->locationOccupancy($brandId, $locationId);
        if ($occupancy['on_hand'] <> 0.0) {
            throw new RuntimeException('Occupied location cannot be deactivated or archived.');
        }
        if ($occupancy['open_operations'] > 0) {
            throw new RuntimeException('Location with open warehouse operations cannot be deactivated or archived.');
        }
        if ($archive && $occupancy['active_children'] > 0) {
            throw new RuntimeException('Location with active child locations cannot be archived.');
        }
    }

    private function locationOccupancy(string $brandId, int $locationId): array
    {
        $row = $this->fetchOne(
            "SELECT
                COALESCE((SELECT SUM(quantity_on_hand) FROM inventory_stock_balances
                          WHERE brand_id = ? AND location_id = ? AND status = 'active'),0) on_hand,
                (SELECT COUNT(*) FROM inventory_warehouse_locations
                 WHERE brand_id = ? AND parent_id = ? AND status = 'active') active_children,
                0 open_operations",
            array($brandId, $locationId, $brandId, $locationId)
        );
        return array(
            'on_hand' => (float) ($row['on_hand'] ?? 0),
            'active_children' => (int) ($row['active_children'] ?? 0),
            'open_operations' => (int) ($row['open_operations'] ?? 0),
        );
    }

    private function assertNoLocationCycle(string $brandId, int $locationId, int $parentId): void
    {
        if ($locationId <= 0 || $parentId <= 0) {
            return;
        }
        $visited = array();
        $current = $parentId;
        for ($depth = 0; $depth < 100 && $current > 0; $depth++) {
            if ($current === $locationId || isset($visited[$current])) {
                throw new RuntimeException('Location parent relationship would create a circular hierarchy.');
            }
            $visited[$current] = true;
            $row = $this->fetchOne('SELECT parent_id FROM inventory_warehouse_locations WHERE id = ? AND brand_id = ? LIMIT 1', array($current, $brandId));
            $current = (int) ($row['parent_id'] ?? 0);
        }
    }

    private function assertRootLocationType(string $type): void
    {
        if (!in_array($type, array('receiving_staging','zone','aisle','rack','shelf','bin','pallet_position','bulk_zone','floor_position','yard_position','secure_cage','cold_storage','qc_hold','quarantine'), true)) {
            throw new RuntimeException('This location type requires a valid parent location.');
        }
    }

    private function assertParentChildTypes(string $parent, string $child): void
    {
        $matrix = array(
            'zone' => array('zone','aisle','rack','shelf','bin','pallet_position','floor_position','bulk_zone','yard_position','secure_cage','cold_storage','qc_hold','quarantine'),
            'aisle' => array('rack','shelf','bin','pallet_position','floor_position'),
            'rack' => array('shelf','bin','pallet_position'),
            'shelf' => array('bin','pallet_position'),
            'bulk_zone' => array('pallet_position','floor_position','yard_position'),
            'secure_cage' => array('rack','shelf','bin','pallet_position','floor_position','bulk_zone'),
            'cold_storage' => array('rack','shelf','bin','pallet_position','floor_position','bulk_zone'),
            'receiving_staging' => array('floor_position','pallet_position'),
            'qc_hold' => array('floor_position','pallet_position','secure_cage'),
            'quarantine' => array('floor_position','pallet_position','secure_cage'),
        );
        if (!isset($matrix[$parent]) || !in_array($child, $matrix[$parent], true)) {
            throw new RuntimeException('The selected parent/child location type combination is not valid.');
        }
    }

    private function locationFlagDefaults(string $type): array
    {
        $stock = in_array($type, array('bin','shelf','pallet_position','floor_position','bulk_zone','yard_position','secure_cage','cold_storage'), true) ? 1 : 0;
        return array(
            'is_stock_holding' => $stock,
            'is_pickable' => $stock && $type !== 'yard_position' ? 1 : 0,
            'is_putaway_enabled' => $stock,
        );
    }

    private function locationPaths(string $brandId): array
    {
        $rows = $this->fetchAll(
            "SELECT l.id, l.parent_id, l.location_name, l.location_code, l.warehouse_id,
                    w.warehouse_code, w.warehouse_name
             FROM inventory_warehouse_locations l
             JOIN inventory_warehouses w ON w.id = l.warehouse_id AND w.brand_id = l.brand_id
             WHERE l.brand_id = ? AND l.status <> 'archived'",
            array($brandId)
        );
        $byId = array();
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        $paths = array();
        foreach ($byId as $id => $row) {
            $parts = array();
            $seen = array();
            $current = $id;
            while ($current > 0 && isset($byId[$current]) && !isset($seen[$current])) {
                $seen[$current] = true;
                array_unshift($parts, (string) ($byId[$current]['location_name'] ?: $byId[$current]['location_code']));
                $current = (int) ($byId[$current]['parent_id'] ?? 0);
            }
            array_unshift($parts, (string) ($row['warehouse_code'] ?: $row['warehouse_name']));
            $paths[$id] = implode(' / ', $parts);
        }
        return $paths;
    }

    private function normaliseTypes($value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $value, -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($value)) {
            return array();
        }
        $types = array();
        foreach ($value as $type) {
            $type = trim((string) $type);
            if (in_array($type, self::LOCATION_TYPES, true)) {
                $types[$type] = $type;
            }
        }
        return array_values($types);
    }

    private function decodeTypes($value): array
    {
        if ($value === null || $value === '') {
            return array();
        }
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        return is_array($decoded) ? array_values($decoded) : array();
    }

    private function brandId(array $context): string
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Invalid Inventory brand context.');
        }
        return $brandId;
    }

    private function makeCode(string $prefix, string $value): string
    {
        $code = strtoupper((string) preg_replace('/[^A-Za-z0-9]+/', '-', trim($value)));
        $code = trim($code, '-');
        return $prefix . '-' . ($code !== '' ? substr($code, 0, 70) : strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)));
    }

    private function nullableNumber($value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }

    private function nullableInt($value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
