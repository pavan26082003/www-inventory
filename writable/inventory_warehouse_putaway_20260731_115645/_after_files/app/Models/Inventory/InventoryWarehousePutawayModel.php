<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Inventory-owned warehouse hierarchy, storage profile, putaway and locator service.
 *
 * Stock writes are intentionally delegated to InventoryStockPostingService. This
 * class never inserts or updates stock balances, stock ledgers or stock vouchers.
 * PHP 7.4 compatible.
 */
class InventoryWarehousePutawayModel extends InventoryBaseModel
{
    private const LOCATION_TYPES = array(
        'receiving_staging', 'zone', 'rack', 'shelf', 'bin', 'pallet_position',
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
        $branchId = (int) ($context['branch_id'] ?? 0);
        $taskCounts = $this->fetchOne(
            "SELECT COUNT(*) AS total_tasks,
                    SUM(status IN ('pending','assigned','in_progress','partially_putaway','blocked','exception')) AS open_tasks,
                    SUM(status = 'completed') AS completed_tasks,
                    SUM(status IN ('blocked','exception')) AS exception_tasks
             FROM inventory_putaway_tasks
             WHERE brand_id = ? AND (? = 0 OR branch_id = ?)",
            array($brandId, $branchId, $branchId)
        );

        $locationCounts = $this->fetchOne(
            "SELECT COUNT(*) AS total_locations,
                    SUM(status = 'active') AS active_locations,
                    SUM(status = 'active' AND is_stock_holding = 1) AS stock_holding_locations,
                    SUM(status = 'active' AND is_receiving_staging = 1) AS receiving_locations
             FROM inventory_warehouse_locations
             WHERE brand_id = ? AND (? = 0 OR branch_id = ?)",
            array($brandId, $branchId, $branchId)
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
        return $this->fetchAll(
            "SELECT w.*,
                    (SELECT COUNT(*) FROM inventory_warehouse_locations l
                     WHERE l.brand_id = w.brand_id AND l.warehouse_id = w.id AND l.status <> 'archived') AS location_count,
                    COALESCE((SELECT SUM(sb.quantity_on_hand) FROM inventory_stock_balances sb
                              WHERE sb.brand_id = w.brand_id AND sb.warehouse_id = w.id AND sb.status = 'active'), 0) AS on_hand_quantity,
                    COALESCE((SELECT SUM(sb.available_quantity) FROM inventory_stock_balances sb
                              WHERE sb.brand_id = w.brand_id AND sb.warehouse_id = w.id AND sb.status = 'active'), 0) AS available_quantity
             FROM inventory_warehouses w
             WHERE w.brand_id = ? AND w.status <> 'archived'
             ORDER BY w.branch_id ASC, w.is_default DESC, w.warehouse_name ASC",
            array($brandId)
        );
    }

    public function saveWarehouse(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $contextBranchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $id = (int) ($payload['id'] ?? 0);
        $branchId = (int) ($payload['branch_id'] ?? $contextBranchId);
        $name = trim((string) ($payload['warehouse_name'] ?? ''));
        $code = strtoupper(trim((string) ($payload['warehouse_code'] ?? '')));
        $type = trim((string) ($payload['warehouse_type'] ?? 'main'));
        $status = trim((string) ($payload['status'] ?? 'active'));
        $isDefault = !empty($payload['is_default']) ? 1 : 0;

        if ($branchId <= 0 || $name === '') {
            throw new RuntimeException('Branch and warehouse name are required.');
        }
        $this->assertBranchBelongsToBrand($brandId, $branchId);
        if ($code === '') {
            $code = $this->makeCode('WH', $name);
        }
        if (!in_array($type, array('main','branch','production','transit','returns','scrap','third_party'), true)) {
            throw new RuntimeException('Warehouse type is invalid.');
        }
        if (!in_array($status, array('active','inactive','archived'), true)) {
            throw new RuntimeException('Warehouse status is invalid.');
        }

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_warehouses WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
            if (empty($old)) {
                throw new RuntimeException('Warehouse not found in the active brand.');
            }
            if ((int) ($old['branch_id'] ?? 0) !== $branchId) {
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
                 WHERE brand_id = ? AND branch_id = ? AND is_default = 1 AND status <> 'archived' AND id <> ?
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
            $this->commit();
            return array('id' => $savedId, 'is_default' => $isDefault);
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
        $status = (string) ($row['status'] ?? '') === 'active' ? 'inactive' : 'active';
        if ($status !== 'active') {
            $this->assertWarehouseCanDeactivate($brandId, $id);
            if ((int) ($row['is_default'] ?? 0) === 1) {
                throw new RuntimeException('Select a replacement default warehouse before deactivating this warehouse.');
            }
        }
        $this->updateRows('inventory_warehouses', array(
            'status' => $status,
            'updated_by_user_id' => (int) ($context['user_id'] ?? 0) ?: null,
        ), array('id' => $id, 'brand_id' => $brandId));
        return array('id' => $id, 'status' => $status);
    }

    public function listLocations(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $branchId = (int) ($filters['branch_id'] ?? 0);
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $status = trim((string) ($filters['status'] ?? ''));
        $where = array('l.brand_id = ?', "l.status <> 'archived'");
        $params = array($brandId);
        if ($branchId > 0) {
            $where[] = 'l.branch_id = ?';
            $params[] = $branchId;
        }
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
                    (SELECT COUNT(*) FROM inventory_putaway_allocations pa
                     WHERE pa.brand_id = l.brand_id
                       AND (pa.source_location_id = l.id OR pa.target_location_id = l.id)
                       AND pa.status IN ('pending','assigned','in_progress','partially_putaway','blocked','exception')) AS open_operation_count,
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
        if (!in_array($status, array('active','inactive','blocked','archived'), true)) {
            throw new RuntimeException('Location status is invalid.');
        }
        if ($code === '') {
            $code = $this->makeCode('LOC', $name);
        }

        $warehouse = $this->fetchOne(
            "SELECT * FROM inventory_warehouses WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($warehouseId, $brandId)
        );
        if (empty($warehouse)) {
            throw new RuntimeException('Warehouse is inactive, invalid or belongs to another brand.');
        }
        $branchId = (int) ($warehouse['branch_id'] ?? 0);
        if ($branchId <= 0) {
            throw new RuntimeException('The selected warehouse must belong to a branch.');
        }
        $this->assertBranchBelongsToBrand($brandId, $branchId);

        $old = array();
        if ($id > 0) {
            $old = $this->fetchOne('SELECT * FROM inventory_warehouse_locations WHERE id = ? AND brand_id = ? LIMIT 1', array($id, $brandId));
            if (empty($old)) {
                throw new RuntimeException('Location not found in the active brand.');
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
        $status = (string) ($row['status'] ?? '') === 'active' ? 'inactive' : 'active';
        if ($status !== 'active') {
            $this->assertLocationCanDeactivate($brandId, $id, false);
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

    public function listStorageProfiles(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $search = trim((string) ($filters['search'] ?? ''));
        $where = array('i.brand_id = ?', "i.status <> 'archived'", 'i.is_stockable = 1');
        $params = array($brandId);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = '(i.item_code LIKE ? OR i.sku LIKE ? OR i.item_name LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $rows = $this->fetchAll(
            "SELECT i.id AS item_id, i.item_code, i.sku, i.item_name, i.item_type,
                    i.weight_kg, i.length_cm, i.width_cm, i.height_cm,
                    p.id AS profile_id, p.storage_mode, p.preferred_location_type,
                    p.allowed_location_types, p.preferred_zone_id,
                    p.requires_secure_storage, p.requires_cold_storage,
                    p.requires_hazardous_storage, p.requires_floor_space,
                    p.requires_pallet, p.stackable, p.maximum_stack_height,
                    p.unit_weight, p.unit_volume, p.lot_separation_required,
                    p.serial_separation_required, p.status AS profile_status
             FROM inventory_items i
             LEFT JOIN inventory_item_storage_profiles p
               ON p.brand_id = i.brand_id AND p.item_id = i.id AND p.status <> 'archived'
             WHERE " . implode(' AND ', $where) . "
             ORDER BY (p.id IS NULL) DESC, i.item_name ASC LIMIT 1000",
            $params
        );
        foreach ($rows as &$row) {
            $row['allowed_location_types'] = $this->decodeTypes($row['allowed_location_types'] ?? null);
            $row['requires_business_confirmation'] = empty($row['profile_id']) ? 1 : 0;
        }
        unset($row);
        return $rows;
    }

    public function saveStorageProfile(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $userId = (int) ($context['user_id'] ?? 0);
        $itemId = (int) ($payload['item_id'] ?? 0);
        $item = $this->fetchOne(
            "SELECT id FROM inventory_items WHERE id = ? AND brand_id = ? AND status = 'active' AND is_stockable = 1 LIMIT 1",
            array($itemId, $brandId)
        );
        if (empty($item)) {
            throw new RuntimeException('Active stockable item is required.');
        }
        $mode = trim((string) ($payload['storage_mode'] ?? 'flexible'));
        if (!in_array($mode, array('flexible','restricted','dedicated','bulk','floor','pallet'), true)) {
            throw new RuntimeException('Storage mode is invalid.');
        }
        $preferredType = trim((string) ($payload['preferred_location_type'] ?? ''));
        if ($preferredType !== '' && !in_array($preferredType, self::LOCATION_TYPES, true)) {
            throw new RuntimeException('Preferred location type is invalid.');
        }
        $allowed = $this->normaliseTypes($payload['allowed_location_types'] ?? array());
        if ($mode === 'restricted' && empty($allowed)) {
            throw new RuntimeException('Restricted storage profiles require at least one allowed location type.');
        }
        $preferredZoneId = (int) ($payload['preferred_zone_id'] ?? 0);
        if ($preferredZoneId > 0) {
            $zone = $this->fetchOne(
                "SELECT id FROM inventory_warehouse_locations
                 WHERE id = ? AND brand_id = ? AND location_type IN ('zone','bulk_zone','secure_cage','cold_storage') AND status = 'active' LIMIT 1",
                array($preferredZoneId, $brandId)
            );
            if (empty($zone)) {
                throw new RuntimeException('Preferred zone is invalid or inactive.');
            }
        }
        $data = array(
            'storage_mode' => $mode,
            'preferred_location_type' => $preferredType !== '' ? $preferredType : null,
            'allowed_location_types' => !empty($allowed) ? json_encode(array_values($allowed)) : null,
            'preferred_zone_id' => $preferredZoneId ?: null,
            'requires_secure_storage' => !empty($payload['requires_secure_storage']) ? 1 : 0,
            'requires_cold_storage' => !empty($payload['requires_cold_storage']) ? 1 : 0,
            'requires_hazardous_storage' => !empty($payload['requires_hazardous_storage']) ? 1 : 0,
            'requires_floor_space' => !empty($payload['requires_floor_space']) ? 1 : 0,
            'requires_pallet' => !empty($payload['requires_pallet']) ? 1 : 0,
            'stackable' => array_key_exists('stackable', $payload) ? (!empty($payload['stackable']) ? 1 : 0) : 1,
            'maximum_stack_height' => $this->nullableNumber($payload['maximum_stack_height'] ?? null),
            'unit_weight' => $this->nullableNumber($payload['unit_weight'] ?? null),
            'unit_volume' => $this->nullableNumber($payload['unit_volume'] ?? null),
            'lot_separation_required' => !empty($payload['lot_separation_required']) ? 1 : 0,
            'serial_separation_required' => !empty($payload['serial_separation_required']) ? 1 : 0,
            'status' => trim((string) ($payload['status'] ?? 'active')) ?: 'active',
            'updated_by_user_id' => $userId ?: null,
        );
        $existing = $this->fetchOne('SELECT id FROM inventory_item_storage_profiles WHERE brand_id = ? AND item_id = ? LIMIT 1', array($brandId, $itemId));
        if (!empty($existing)) {
            $this->updateRows('inventory_item_storage_profiles', $data, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            $id = (int) $existing['id'];
        } else {
            $data['brand_id'] = $brandId;
            $data['item_id'] = $itemId;
            $data['created_by_user_id'] = $userId ?: null;
            $data['created_at'] = $this->now();
            $id = $this->insertRow('inventory_item_storage_profiles', $data);
            if ($id <= 0) {
                throw new RuntimeException('Unable to save item storage profile.');
            }
        }
        return array('id' => $id, 'item_id' => $itemId);
    }

    public function createPutawayTask(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $contextBranchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $inboundId = (int) ($payload['inbound_delivery_id'] ?? ($payload['delivery_id'] ?? 0));
        if ($inboundId <= 0) {
            throw new RuntimeException('Inbound delivery is required.');
        }
        $delivery = $this->fetchOne('SELECT * FROM inventory_inbound_deliveries WHERE id = ? AND brand_id = ? LIMIT 1', array($inboundId, $brandId));
        if (empty($delivery)) {
            throw new RuntimeException('Inbound delivery not found.');
        }
        $branchId = (int) ($delivery['branch_id'] ?? 0);
        if ($branchId <= 0 || ($contextBranchId > 0 && $branchId !== $contextBranchId)) {
            throw new RuntimeException('Inbound delivery belongs to another branch.');
        }
        $warehouseId = (int) ($delivery['warehouse_id'] ?? 0);
        $sourceLocationId = (int) ($delivery['receiving_location_id'] ?? 0);
        $this->assertReceivingAssignment($brandId, $branchId, $warehouseId, $sourceLocationId);

        $existing = $this->fetchOne('SELECT * FROM inventory_putaway_tasks WHERE brand_id = ? AND inbound_delivery_id = ? LIMIT 1', array($brandId, $inboundId));
        if (!empty($existing)) {
            return array('id' => (int) $existing['id'], 'task_no' => $existing['task_no'], 'status' => $existing['status'], 'already_exists' => true);
        }
        $lines = $this->fetchAll(
            "SELECT * FROM inventory_inbound_receiving_lines
             WHERE brand_id = ? AND inbound_delivery_id = ? AND accepted_qty > posted_quantity
             ORDER BY id",
            array($brandId, $inboundId)
        );
        if (empty($lines)) {
            throw new RuntimeException('No accepted quantity is pending putaway. Complete receiving lines first.');
        }
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = 'putaway:inbound:' . $inboundId;
        }
        $taskNo = 'PUT-' . date('Ymd-His') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        $this->beginTransaction();
        try {
            $taskId = $this->insertRow('inventory_putaway_tasks', array(
                'brand_id' => $brandId, 'branch_id' => $branchId, 'task_no' => $taskNo,
                'inbound_delivery_id' => $inboundId, 'warehouse_id' => $warehouseId,
                'source_location_id' => $sourceLocationId,
                'assigned_user_id' => (int) ($payload['assigned_user_id'] ?? 0) ?: null,
                'status' => 'pending', 'idempotency_key' => $idempotencyKey,
                'created_by_user_id' => $userId ?: null, 'created_at' => $this->now(),
            ));
            if ($taskId <= 0) {
                throw new RuntimeException('Unable to create putaway task.');
            }
            foreach ($lines as $line) {
                $accepted = max(0, (float) $line['accepted_qty'] - (float) $line['posted_quantity']);
                $lineId = $this->insertRow('inventory_putaway_task_lines', array(
                    'brand_id' => $brandId, 'putaway_task_id' => $taskId,
                    'inbound_receiving_line_id' => (int) $line['id'], 'item_id' => (int) $line['item_id'],
                    'accepted_quantity' => $accepted, 'planned_quantity' => 0,
                    'confirmed_quantity' => 0, 'posted_quantity' => 0,
                    'batch_id' => (int) ($line['batch_id'] ?? 0) ?: null,
                    'serial_id' => (int) ($line['serial_id'] ?? 0) ?: null,
                    'status' => 'pending', 'created_at' => $this->now(),
                ));
                if ($lineId <= 0) {
                    throw new RuntimeException('Unable to create putaway task line.');
                }
            }
            $this->updateRows('inventory_inbound_deliveries', array('putaway_status' => 'pending'), array('id' => $inboundId, 'brand_id' => $brandId));
            $this->addInventoryAuditLog(array(
                'brand_id' => $brandId, 'branch_id' => $branchId, 'user_id' => $userId,
                'action_key' => 'inventory.putaway.task.created', 'record_table' => 'inventory_putaway_tasks',
                'record_id' => $taskId, 'new_data' => array('inbound_delivery_id' => $inboundId, 'task_no' => $taskNo),
            ));
            $this->commit();
            return array('id' => $taskId, 'task_no' => $taskNo, 'status' => 'pending');
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function listPutawayTasks(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $branchId = (int) ($filters['branch_id'] ?? ($context['branch_id'] ?? 0));
        $status = trim((string) ($filters['status'] ?? ''));
        $where = array('t.brand_id = ?');
        $params = array($brandId);
        if ($branchId > 0) {
            $where[] = 't.branch_id = ?';
            $params[] = $branchId;
        }
        if ($status !== '' && $status !== 'all') {
            $where[] = 't.status = ?';
            $params[] = $status;
        }
        $tasks = $this->fetchAll(
            "SELECT t.*, d.delivery_no, d.delivery_date, d.inbound_status, d.putaway_status,
                    w.warehouse_code, w.warehouse_name, src.location_code AS source_location_code,
                    src.location_name AS source_location_name,
                    COALESCE(SUM(tl.accepted_quantity), 0) AS accepted_quantity,
                    COALESCE(SUM(tl.planned_quantity), 0) AS planned_quantity,
                    COALESCE(SUM(tl.posted_quantity), 0) AS posted_quantity
             FROM inventory_putaway_tasks t
             JOIN inventory_inbound_deliveries d ON d.id = t.inbound_delivery_id AND d.brand_id = t.brand_id
             JOIN inventory_warehouses w ON w.id = t.warehouse_id AND w.brand_id = t.brand_id
             JOIN inventory_warehouse_locations src ON src.id = t.source_location_id AND src.brand_id = t.brand_id
             LEFT JOIN inventory_putaway_task_lines tl ON tl.putaway_task_id = t.id AND tl.brand_id = t.brand_id
             WHERE " . implode(' AND ', $where) . "
             GROUP BY t.id ORDER BY t.created_at DESC, t.id DESC LIMIT 300",
            $params
        );
        foreach ($tasks as &$task) {
            $task['lines'] = $this->taskLines((int) $task['id'], $brandId);
        }
        unset($task);
        return $tasks;
    }

    public function assignPutaway(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $contextBranchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $taskId = (int) ($payload['task_id'] ?? 0);
        $allocations = isset($payload['allocations']) && is_array($payload['allocations']) ? $payload['allocations'] : array();
        if ($taskId <= 0 || empty($allocations)) {
            throw new RuntimeException('Putaway task and one or more allocations are required.');
        }
        $task = $this->fetchOne('SELECT * FROM inventory_putaway_tasks WHERE id = ? AND brand_id = ? LIMIT 1', array($taskId, $brandId));
        if (empty($task) || in_array((string) ($task['status'] ?? ''), array('completed','cancelled'), true)) {
            throw new RuntimeException('Putaway task is not open for assignment.');
        }
        if ($contextBranchId > 0 && (int) $task['branch_id'] !== $contextBranchId) {
            throw new RuntimeException('Putaway task belongs to another branch.');
        }

        $this->beginTransaction();
        try {
            $created = array();
            $addedByLine = array();
            foreach ($allocations as $index => $allocation) {
                if (!is_array($allocation)) {
                    continue;
                }
                $taskLineId = (int) ($allocation['task_line_id'] ?? 0);
                $targetId = (int) ($allocation['target_location_id'] ?? 0);
                $planned = (float) ($allocation['planned_quantity'] ?? 0);
                if ($taskLineId <= 0 || $targetId <= 0 || $planned <= 0) {
                    throw new RuntimeException('Each allocation requires a task line, storage destination and quantity.');
                }
                $line = $this->fetchOne(
                    'SELECT * FROM inventory_putaway_task_lines WHERE id = ? AND putaway_task_id = ? AND brand_id = ? LIMIT 1 FOR UPDATE',
                    array($taskLineId, $taskId, $brandId)
                );
                if (empty($line)) {
                    throw new RuntimeException('Putaway task line is invalid.');
                }
                $alreadyPlanned = $this->fetchOne(
                    "SELECT COALESCE(SUM(planned_quantity), 0) AS qty FROM inventory_putaway_allocations
                     WHERE brand_id = ? AND putaway_task_line_id = ? AND status <> 'cancelled'",
                    array($brandId, $taskLineId)
                );
                // The transaction can see allocations inserted earlier in this request,
                // so the database sum is already the complete planned amount.
                $inRequest = (float) ($addedByLine[$taskLineId] ?? 0);
                $remaining = (float) $line['accepted_quantity'] - (float) $alreadyPlanned['qty'];
                if ($planned > $remaining + 0.0001) {
                    throw new RuntimeException('Planned quantity exceeds the remaining accepted quantity for task line #' . $taskLineId . '.');
                }
                $batchId = (int) ($allocation['batch_id'] ?? ($line['batch_id'] ?? 0));
                $serialId = (int) ($allocation['serial_id'] ?? ($line['serial_id'] ?? 0));
                $this->assertSuitableDestination(
                    $context,
                    (int) $line['item_id'],
                    (int) $task['warehouse_id'],
                    $targetId,
                    $planned,
                    $batchId,
                    $serialId
                );
                $key = trim((string) ($allocation['idempotency_key'] ?? ''));
                if ($key === '') {
                    $key = 'putaway:' . $taskId . ':' . $taskLineId . ':' . $targetId . ':' . $index . ':' . number_format($planned, 4, '.', '');
                }
                $existing = $this->fetchOne('SELECT id FROM inventory_putaway_allocations WHERE brand_id = ? AND idempotency_key = ? LIMIT 1', array($brandId, $key));
                if (!empty($existing)) {
                    $created[] = (int) $existing['id'];
                    continue;
                }
                $allocationId = $this->insertRow('inventory_putaway_allocations', array(
                    'brand_id' => $brandId, 'branch_id' => (int) $task['branch_id'],
                    'putaway_task_id' => $taskId, 'putaway_task_line_id' => $taskLineId,
                    'inbound_delivery_id' => (int) $task['inbound_delivery_id'],
                    'inbound_receiving_line_id' => (int) $line['inbound_receiving_line_id'],
                    'item_id' => (int) $line['item_id'], 'source_location_id' => (int) $task['source_location_id'],
                    'target_location_id' => $targetId, 'planned_quantity' => $planned,
                    'confirmed_quantity' => 0, 'batch_id' => $batchId ?: null,
                    'serial_id' => $serialId ?: null,
                    'assigned_user_id' => (int) ($allocation['assigned_user_id'] ?? ($payload['assigned_user_id'] ?? 0)) ?: null,
                    'status' => 'assigned', 'idempotency_key' => $key,
                    'created_by_user_id' => $userId ?: null, 'created_at' => $this->now(),
                ));
                if ($allocationId <= 0) {
                    throw new RuntimeException('Unable to save putaway allocation.');
                }
                $created[] = $allocationId;
                $addedByLine[$taskLineId] = $inRequest + $planned;
            }
            foreach (array_keys($addedByLine) as $lineId) {
                $sum = $this->fetchOne(
                    "SELECT COALESCE(SUM(planned_quantity), 0) AS qty FROM inventory_putaway_allocations
                     WHERE brand_id = ? AND putaway_task_line_id = ? AND status <> 'cancelled'",
                    array($brandId, $lineId)
                );
                $this->updateRows('inventory_putaway_task_lines', array(
                    'planned_quantity' => (float) ($sum['qty'] ?? 0),
                    'status' => 'assigned',
                ), array('id' => (int) $lineId, 'brand_id' => $brandId));
            }
            $this->updateRows('inventory_putaway_tasks', array(
                'assigned_user_id' => (int) ($payload['assigned_user_id'] ?? 0) ?: ($task['assigned_user_id'] ?? null),
                'status' => 'assigned', 'updated_by_user_id' => $userId ?: null,
            ), array('id' => $taskId, 'brand_id' => $brandId));
            $this->updateRows('inventory_inbound_deliveries', array('putaway_status' => 'assigned'), array('id' => (int) $task['inbound_delivery_id'], 'brand_id' => $brandId));
            $this->commit();
            return array('task_id' => $taskId, 'allocation_ids' => $created, 'status' => 'assigned');
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    public function confirmPutaway(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $contextBranchId = (int) ($context['branch_id'] ?? 0);
        $userId = (int) ($context['user_id'] ?? 0);
        $allocationId = (int) ($payload['allocation_id'] ?? 0);
        if ($allocationId <= 0) {
            throw new RuntimeException('Putaway allocation is required.');
        }

        $this->beginTransaction();
        try {
            $allocation = $this->fetchOne(
                "SELECT a.*, t.warehouse_id, t.status AS task_status, tl.accepted_quantity,
                        tl.posted_quantity AS line_posted_quantity
                 FROM inventory_putaway_allocations a
                 JOIN inventory_putaway_tasks t ON t.id = a.putaway_task_id AND t.brand_id = a.brand_id
                 JOIN inventory_putaway_task_lines tl ON tl.id = a.putaway_task_line_id AND tl.brand_id = a.brand_id
                 WHERE a.id = ? AND a.brand_id = ? LIMIT 1 FOR UPDATE",
                array($allocationId, $brandId)
            );
            if (empty($allocation)) {
                throw new RuntimeException('Putaway allocation not found.');
            }
            if ($contextBranchId > 0 && (int) $allocation['branch_id'] !== $contextBranchId) {
                throw new RuntimeException('Putaway allocation belongs to another branch.');
            }
            if ((string) $allocation['status'] === 'completed') {
                $this->commit();
                return $this->completedAllocationResult($allocation, true);
            }

            $voucher = $this->postedAllocationVoucher($brandId, $allocationId);
            if (!empty($voucher)) {
                $this->finaliseAllocationFromVoucher($allocation, $voucher, $userId);
                $this->commit();
                $this->refreshTaskStatus($context, (int) $allocation['putaway_task_id']);
                return $this->completedAllocationResult(array_merge($allocation, array(
                    'stock_voucher_id' => $voucher['voucher_id'],
                    'stock_voucher_item_id' => $voucher['voucher_item_id'],
                    'stock_ledger_id' => $voucher['ledger_id'],
                    'confirmed_quantity' => $voucher['quantity'],
                    'status' => 'completed',
                )), true);
            }
            if ((string) $allocation['status'] === 'in_progress') {
                throw new RuntimeException('This allocation is already being confirmed. Retry after the current posting finishes.');
            }
            if (in_array((string) $allocation['status'], array('cancelled','blocked','exception'), true)) {
                throw new RuntimeException('This allocation is not available for confirmation.');
            }
            $quantity = (float) ($payload['confirmed_quantity'] ?? $allocation['planned_quantity']);
            $plannedRemaining = (float) $allocation['planned_quantity'] - (float) $allocation['confirmed_quantity'];
            if ($quantity <= 0 || abs($quantity - $plannedRemaining) > 0.0001) {
                throw new RuntimeException('Confirm the full remaining allocation quantity. Split the allocation first for a partial putaway.');
            }
            $lineRemaining = (float) $allocation['accepted_quantity'] - (float) $allocation['line_posted_quantity'];
            if ($quantity > $lineRemaining + 0.0001) {
                throw new RuntimeException('Confirmed quantity exceeds the remaining accepted or unposted quantity.');
            }
            $this->assertSuitableDestination(
                $context, (int) $allocation['item_id'], (int) $allocation['warehouse_id'],
                (int) $allocation['target_location_id'], $quantity,
                (int) ($allocation['batch_id'] ?? 0), (int) ($allocation['serial_id'] ?? 0)
            );
            $this->updateRows('inventory_putaway_allocations', array(
                'status' => 'in_progress', 'updated_by_user_id' => $userId ?: null,
            ), array('id' => $allocationId, 'brand_id' => $brandId));
            $this->updateRows('inventory_putaway_tasks', array(
                'status' => 'in_progress', 'started_at' => $this->now(), 'updated_by_user_id' => $userId ?: null,
            ), array('id' => (int) $allocation['putaway_task_id'], 'brand_id' => $brandId));
            $this->commit();

            try {
                $posting = (new InventoryStockPostingService())->postMovement($context, array(
                    'item_id' => (int) $allocation['item_id'],
                    'warehouse_id' => (int) $allocation['warehouse_id'],
                    'location_id' => (int) $allocation['target_location_id'],
                    'quantity' => $quantity,
                    'unit_cost' => 0,
                    'voucher_date' => $this->today(),
                    'reference_type' => 'putaway_allocation',
                    'reference_id' => $allocationId,
                    'batch_id' => (int) ($allocation['batch_id'] ?? 0),
                    'serial_id' => (int) ($allocation['serial_id'] ?? 0),
                    'remarks' => 'Putaway confirmation for allocation #' . $allocationId,
                ), 'stock_in');
            } catch (\Throwable $postingError) {
                // A failed official posting must be retryable. If the posting committed but
                // the response was lost, the retry path reconciles by reference before posting.
                $postedAfterError = $this->postedAllocationVoucher($brandId, $allocationId);
                if (empty($postedAfterError)) {
                    $this->updateRows('inventory_putaway_allocations', array(
                        'status' => 'assigned',
                        'exception_reason' => substr($postingError->getMessage(), 0, 500),
                        'updated_by_user_id' => $userId ?: null,
                    ), array('id' => $allocationId, 'brand_id' => $brandId));
                    $this->updateRows('inventory_putaway_tasks', array(
                        'status' => 'assigned',
                        'updated_by_user_id' => $userId ?: null,
                    ), array('id' => (int) $allocation['putaway_task_id'], 'brand_id' => $brandId));
                }
                throw $postingError;
            }

            $this->beginTransaction();
            try {
                $locked = $this->fetchOne('SELECT * FROM inventory_putaway_allocations WHERE id = ? AND brand_id = ? LIMIT 1 FOR UPDATE', array($allocationId, $brandId));
                $this->updateRows('inventory_putaway_allocations', array(
                    'confirmed_quantity' => $quantity, 'status' => 'completed',
                    'confirmed_at' => $this->now(), 'stock_voucher_id' => (int) ($posting['voucher_id'] ?? 0) ?: null,
                    'stock_voucher_item_id' => (int) ($posting['voucher_item_id'] ?? 0) ?: null,
                    'stock_ledger_id' => (int) ($posting['ledger_id'] ?? 0) ?: null,
                    'updated_by_user_id' => $userId ?: null,
                ), array('id' => $allocationId, 'brand_id' => $brandId));
                $this->recalculateLine((int) $locked['putaway_task_line_id'], $brandId);
                $this->addInventoryAuditLog(array(
                    'brand_id' => $brandId, 'branch_id' => (int) $locked['branch_id'], 'user_id' => $userId,
                    'action_key' => 'inventory.putaway.confirmed', 'record_table' => 'inventory_putaway_allocations',
                    'record_id' => $allocationId, 'new_data' => array(
                        'quantity' => $quantity, 'target_location_id' => (int) $locked['target_location_id'],
                        'voucher_id' => (int) ($posting['voucher_id'] ?? 0),
                    ),
                ));
                $this->commit();
            } catch (\Throwable $e) {
                $this->rollback();
                throw $e;
            }
            $taskState = $this->refreshTaskStatus($context, (int) $allocation['putaway_task_id']);
            return array(
                'allocation_id' => $allocationId, 'task_id' => (int) $allocation['putaway_task_id'],
                'confirmed_quantity' => $quantity, 'status' => 'completed',
                'voucher_id' => (int) ($posting['voucher_id'] ?? 0),
                'voucher_item_id' => (int) ($posting['voucher_item_id'] ?? 0),
                'ledger_id' => (int) ($posting['ledger_id'] ?? 0),
                'task_status' => $taskState['status'], 'already_confirmed' => false,
            );
        } catch (\Throwable $e) {
            if ($this->db->errno === 0) {
                try { $this->rollback(); } catch (\Throwable $ignored) {}
            }
            throw $e;
        }
    }

    public function itemLocator(array $context, array $filters = array()): array
    {
        $brandId = $this->brandId($context);
        $contextBranchId = (int) ($context['branch_id'] ?? 0);
        $warehouseId = (int) ($filters['warehouse_id'] ?? 0);
        $locationType = trim((string) ($filters['location_type'] ?? ''));
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $where = array('sb.brand_id = ?', "sb.status = 'active'", 'sb.quantity_on_hand <> 0');
        $params = array($brandId);
        if ($contextBranchId > 0) {
            $where[] = 'sb.branch_id = ?';
            $params[] = $contextBranchId;
        }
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
                    br.branch_name,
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
             LEFT JOIN erp_db.erp_branches br ON br.id = sb.branch_id AND br.brand_id = sb.brand_id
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

    public function assertSuitableDestination(
        array $context,
        int $itemId,
        int $warehouseId,
        int $locationId,
        float $quantity = 0.0,
        int $batchId = 0,
        int $serialId = 0
    ): array {
        $brandId = $this->brandId($context);
        $branchId = (int) ($context['branch_id'] ?? 0);
        $location = $this->fetchOne(
            "SELECT * FROM inventory_warehouse_locations
             WHERE id = ? AND brand_id = ? AND warehouse_id = ? LIMIT 1",
            array($locationId, $brandId, $warehouseId)
        );
        if (empty($location)) {
            throw new RuntimeException('Storage destination belongs to another warehouse or brand.');
        }
        if ($branchId > 0 && (int) ($location['branch_id'] ?? 0) !== $branchId) {
            throw new RuntimeException('Storage destination belongs to another branch.');
        }
        if ((string) ($location['status'] ?? '') !== 'active') {
            throw new RuntimeException('Storage destination is inactive or blocked.');
        }
        if ((int) ($location['is_stock_holding'] ?? 0) !== 1) {
            throw new RuntimeException('Storage destination is structural and cannot hold stock.');
        }
        if ((int) ($location['is_putaway_enabled'] ?? 0) !== 1) {
            throw new RuntimeException('Storage destination is not enabled for putaway.');
        }
        if ((int) ($location['is_receiving_staging'] ?? 0) === 1 || (int) ($location['is_qc_hold'] ?? 0) === 1 || (int) ($location['is_quarantine'] ?? 0) === 1) {
            throw new RuntimeException('Receiving, QC Hold and Quarantine locations are not final available-stock destinations.');
        }

        $profile = $this->fetchOne(
            "SELECT * FROM inventory_item_storage_profiles
             WHERE brand_id = ? AND item_id = ? AND status = 'active' LIMIT 1",
            array($brandId, $itemId)
        );
        if (!empty($profile)) {
            $allowed = $this->decodeTypes($profile['allowed_location_types'] ?? null);
            if (!empty($allowed) && !in_array((string) $location['location_type'], $allowed, true)) {
                throw new RuntimeException('Storage destination type is not allowed by the item storage profile.');
            }
            if ((int) ($profile['requires_secure_storage'] ?? 0) === 1 && (int) ($location['secure_storage'] ?? 0) !== 1) {
                throw new RuntimeException('Item requires secure storage.');
            }
            if ((int) ($profile['requires_cold_storage'] ?? 0) === 1 && (int) ($location['cold_storage'] ?? 0) !== 1) {
                throw new RuntimeException('Item requires cold storage.');
            }
            if ((int) ($profile['requires_hazardous_storage'] ?? 0) === 1 && (int) ($location['hazardous_storage'] ?? 0) !== 1) {
                throw new RuntimeException('Item requires hazardous-material storage.');
            }
            if ((int) ($profile['requires_floor_space'] ?? 0) === 1
                && !in_array((string) $location['location_type'], array('floor_position','bulk_zone','yard_position'), true)) {
                throw new RuntimeException('Item requires a floor, bulk or yard storage destination.');
            }
            if ((int) ($profile['requires_pallet'] ?? 0) === 1 && (string) $location['location_type'] !== 'pallet_position') {
                throw new RuntimeException('Item requires a pallet position.');
            }
            if ((int) ($profile['lot_separation_required'] ?? 0) === 1) {
                if ($batchId <= 0) {
                    throw new RuntimeException('Item requires a batch before putaway.');
                }
                $otherBatch = $this->fetchOne(
                    "SELECT id FROM inventory_stock_balances
                     WHERE brand_id = ? AND warehouse_id = ? AND location_id = ? AND item_id = ?
                       AND status = 'active' AND quantity_on_hand > 0 AND COALESCE(batch_id, 0) <> ? LIMIT 1",
                    array($brandId, $warehouseId, $locationId, $itemId, $batchId)
                );
                if (!empty($otherBatch)) {
                    throw new RuntimeException('Item storage profile requires lot separation at this destination.');
                }
            }
            if ((int) ($profile['serial_separation_required'] ?? 0) === 1 && $serialId <= 0) {
                throw new RuntimeException('Item requires a serial before putaway.');
            }
        }

        $capacity = (float) ($location['capacity_quantity'] ?? 0);
        if ($capacity > 0 && $quantity > 0) {
            $used = $this->fetchOne(
                "SELECT COALESCE(SUM(quantity_on_hand), 0) AS qty FROM inventory_stock_balances
                 WHERE brand_id = ? AND location_id = ? AND status = 'active'",
                array($brandId, $locationId)
            );
            if ((float) ($used['qty'] ?? 0) + $quantity > $capacity + 0.0001) {
                throw new RuntimeException('Storage destination quantity capacity would be exceeded.');
            }
        }
        return $location;
    }

    public function validateInboundAssignment(array $context, int $warehouseId, int $receivingLocationId, ?int $branchId = null): array
    {
        $brandId = $this->brandId($context);
        $resolvedBranchId = $branchId !== null ? $branchId : (int) ($context['branch_id'] ?? 0);
        return $this->assertReceivingAssignment($brandId, $resolvedBranchId, $warehouseId, $receivingLocationId);
    }

    private function assertReceivingAssignment(int $brandId, int $branchId, int $warehouseId, int $receivingLocationId): array
    {
        if ($warehouseId <= 0 || $receivingLocationId <= 0 || $branchId <= 0) {
            throw new RuntimeException('Warehouse and receiving location are required.');
        }
        $warehouse = $this->fetchOne(
            "SELECT * FROM inventory_warehouses
             WHERE id = ? AND brand_id = ? AND branch_id = ? AND status = 'active' LIMIT 1",
            array($warehouseId, $brandId, $branchId)
        );
        if (empty($warehouse)) {
            throw new RuntimeException('Inbound warehouse is invalid, inactive or belongs to another branch.');
        }
        $location = $this->fetchOne(
            "SELECT * FROM inventory_warehouse_locations
             WHERE id = ? AND brand_id = ? AND branch_id = ? AND warehouse_id = ?
               AND status = 'active' AND is_receiving_staging = 1 LIMIT 1",
            array($receivingLocationId, $brandId, $branchId, $warehouseId)
        );
        if (empty($location)) {
            throw new RuntimeException('Receiving location must be an active receiving-staging location in the inbound warehouse and branch.');
        }
        return array('warehouse' => $warehouse, 'location' => $location);
    }

    private function taskLines(int $taskId, int $brandId): array
    {
        $lines = $this->fetchAll(
            "SELECT tl.*, i.item_code, i.sku, i.item_name, rl.batch_no,
                    COALESCE(SUM(CASE WHEN a.status <> 'cancelled' THEN a.planned_quantity ELSE 0 END), 0) AS allocated_quantity
             FROM inventory_putaway_task_lines tl
             JOIN inventory_items i ON i.id = tl.item_id AND i.brand_id = tl.brand_id
             JOIN inventory_inbound_receiving_lines rl ON rl.id = tl.inbound_receiving_line_id AND rl.brand_id = tl.brand_id
             LEFT JOIN inventory_putaway_allocations a ON a.putaway_task_line_id = tl.id AND a.brand_id = tl.brand_id
             WHERE tl.putaway_task_id = ? AND tl.brand_id = ?
             GROUP BY tl.id ORDER BY tl.id",
            array($taskId, $brandId)
        );
        $paths = $this->locationPaths($brandId);
        foreach ($lines as &$line) {
            $allocations = $this->fetchAll(
                "SELECT a.*, l.location_code, l.location_name, l.location_type
                 FROM inventory_putaway_allocations a
                 JOIN inventory_warehouse_locations l ON l.id = a.target_location_id AND l.brand_id = a.brand_id
                 WHERE a.putaway_task_line_id = ? AND a.brand_id = ? ORDER BY a.id",
                array((int) $line['id'], $brandId)
            );
            foreach ($allocations as &$allocation) {
                $allocation['storage_path'] = $paths[(int) $allocation['target_location_id']] ?? (string) $allocation['location_name'];
            }
            unset($allocation);
            $line['allocations'] = $allocations;
            $line['remaining_to_plan'] = max(0, (float) $line['accepted_quantity'] - (float) $line['allocated_quantity']);
            $line['remaining_to_post'] = max(0, (float) $line['accepted_quantity'] - (float) $line['posted_quantity']);
        }
        unset($line);
        return $lines;
    }

    private function refreshTaskStatus(array $context, int $taskId): array
    {
        $brandId = $this->brandId($context);
        $task = $this->fetchOne('SELECT * FROM inventory_putaway_tasks WHERE id = ? AND brand_id = ? LIMIT 1', array($taskId, $brandId));
        if (empty($task)) {
            throw new RuntimeException('Putaway task not found.');
        }
        $sum = $this->fetchOne(
            'SELECT COALESCE(SUM(accepted_quantity),0) accepted, COALESCE(SUM(posted_quantity),0) posted FROM inventory_putaway_task_lines WHERE putaway_task_id = ? AND brand_id = ?',
            array($taskId, $brandId)
        );
        $accepted = (float) ($sum['accepted'] ?? 0);
        $posted = (float) ($sum['posted'] ?? 0);
        $status = $posted <= 0 ? 'assigned' : ($posted + 0.0001 >= $accepted ? 'completed' : 'partially_putaway');
        $data = array('status' => $status, 'updated_by_user_id' => (int) ($context['user_id'] ?? 0) ?: null);
        if ($status === 'completed') {
            $data['completed_at'] = $this->now();
        }
        $this->updateRows('inventory_putaway_tasks', $data, array('id' => $taskId, 'brand_id' => $brandId));
        $inboundData = array('putaway_status' => $status === 'completed' ? 'completed' : $status);
        if ($status !== 'completed') {
            $inboundData['inbound_status'] = 'checking';
        }
        $this->updateRows('inventory_inbound_deliveries', $inboundData, array(
            'id' => (int) $task['inbound_delivery_id'], 'brand_id' => $brandId,
        ));
        if ($status === 'completed') {
            // Reuse the existing Inventory inbound completion seam so its established
            // Request Center / Procurement progress callbacks remain unchanged.
            (new InventoryLogisticsModel($this->db))->updateInboundDeliveryStatus($context, array(
                'id' => (int) $task['inbound_delivery_id'],
                'status' => 'received',
            ));
        }
        return array('id' => $taskId, 'status' => $status, 'accepted_quantity' => $accepted, 'posted_quantity' => $posted);
    }

    private function recalculateLine(int $lineId, int $brandId): void
    {
        $line = $this->fetchOne('SELECT * FROM inventory_putaway_task_lines WHERE id = ? AND brand_id = ? LIMIT 1 FOR UPDATE', array($lineId, $brandId));
        if (empty($line)) {
            throw new RuntimeException('Putaway task line not found.');
        }
        $sum = $this->fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN planned_quantity ELSE 0 END),0) planned,
                    COALESCE(SUM(CASE WHEN status = 'completed' THEN confirmed_quantity ELSE 0 END),0) confirmed
             FROM inventory_putaway_allocations WHERE brand_id = ? AND putaway_task_line_id = ?",
            array($brandId, $lineId)
        );
        $confirmed = (float) ($sum['confirmed'] ?? 0);
        $accepted = (float) $line['accepted_quantity'];
        $status = $confirmed <= 0 ? 'assigned' : ($confirmed + 0.0001 >= $accepted ? 'completed' : 'partially_putaway');
        $this->updateRows('inventory_putaway_task_lines', array(
            'planned_quantity' => (float) ($sum['planned'] ?? 0),
            'confirmed_quantity' => $confirmed,
            'posted_quantity' => $confirmed,
            'status' => $status,
        ), array('id' => $lineId, 'brand_id' => $brandId));
        $this->updateRows('inventory_inbound_receiving_lines', array('posted_quantity' => $confirmed), array(
            'id' => (int) $line['inbound_receiving_line_id'], 'brand_id' => $brandId,
        ));
    }

    private function postedAllocationVoucher(int $brandId, int $allocationId): array
    {
        return $this->fetchOne(
            "SELECT v.id AS voucher_id, vi.id AS voucher_item_id, sl.id AS ledger_id, vi.quantity
             FROM inventory_stock_vouchers v
             JOIN inventory_stock_voucher_items vi ON vi.voucher_id = v.id AND vi.brand_id = v.brand_id
             JOIN inventory_stock_ledger sl ON sl.voucher_item_id = vi.id AND sl.brand_id = vi.brand_id
             WHERE v.brand_id = ? AND v.reference_type = 'putaway_allocation' AND v.reference_id = ?
               AND v.voucher_type = 'stock_in' AND v.status = 'posted'
             ORDER BY v.id DESC LIMIT 1",
            array($brandId, $allocationId)
        );
    }

    private function finaliseAllocationFromVoucher(array $allocation, array $voucher, int $userId): void
    {
        $brandId = (int) $allocation['brand_id'];
        $this->updateRows('inventory_putaway_allocations', array(
            'confirmed_quantity' => (float) $voucher['quantity'], 'status' => 'completed',
            'confirmed_at' => $this->now(), 'stock_voucher_id' => (int) $voucher['voucher_id'],
            'stock_voucher_item_id' => (int) $voucher['voucher_item_id'], 'stock_ledger_id' => (int) $voucher['ledger_id'],
            'updated_by_user_id' => $userId ?: null,
        ), array('id' => (int) $allocation['id'], 'brand_id' => $brandId));
        $this->recalculateLine((int) $allocation['putaway_task_line_id'], $brandId);
    }

    private function completedAllocationResult(array $allocation, bool $alreadyConfirmed): array
    {
        return array(
            'allocation_id' => (int) ($allocation['id'] ?? 0),
            'task_id' => (int) ($allocation['putaway_task_id'] ?? 0),
            'confirmed_quantity' => (float) ($allocation['confirmed_quantity'] ?? 0),
            'status' => 'completed',
            'voucher_id' => (int) ($allocation['stock_voucher_id'] ?? 0),
            'voucher_item_id' => (int) ($allocation['stock_voucher_item_id'] ?? 0),
            'ledger_id' => (int) ($allocation['stock_ledger_id'] ?? 0),
            'already_confirmed' => $alreadyConfirmed,
        );
    }

    private function assertBranchBelongsToBrand(int $brandId, int $branchId): void
    {
        $row = $this->fetchOne(
            "SELECT id FROM erp_db.erp_branches WHERE id = ? AND brand_id = ? AND status = 'active' LIMIT 1",
            array($branchId, $brandId)
        );
        if (empty($row)) {
            throw new RuntimeException('Branch is inactive, invalid or belongs to another brand.');
        }
    }

    private function assertWarehouseCanDeactivate(int $brandId, int $warehouseId): void
    {
        $stock = $this->fetchOne(
            "SELECT COALESCE(SUM(quantity_on_hand),0) qty FROM inventory_stock_balances
             WHERE brand_id = ? AND warehouse_id = ? AND status = 'active'",
            array($brandId, $warehouseId)
        );
        $open = $this->fetchOne(
            "SELECT COUNT(*) cnt FROM inventory_putaway_tasks
             WHERE brand_id = ? AND warehouse_id = ? AND status IN ('pending','assigned','in_progress','partially_putaway','blocked','exception')",
            array($brandId, $warehouseId)
        );
        if ((float) ($stock['qty'] ?? 0) <> 0.0 || (int) ($open['cnt'] ?? 0) > 0) {
            throw new RuntimeException('Warehouse with stock or open putaway operations cannot be deactivated or archived.');
        }
    }

    private function assertLocationCanDeactivate(int $brandId, int $locationId, bool $archive): void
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

    private function locationOccupancy(int $brandId, int $locationId): array
    {
        $row = $this->fetchOne(
            "SELECT
                COALESCE((SELECT SUM(quantity_on_hand) FROM inventory_stock_balances
                          WHERE brand_id = ? AND location_id = ? AND status = 'active'),0) on_hand,
                (SELECT COUNT(*) FROM inventory_warehouse_locations
                 WHERE brand_id = ? AND parent_id = ? AND status = 'active') active_children,
                (SELECT COUNT(*) FROM inventory_putaway_allocations
                 WHERE brand_id = ? AND (source_location_id = ? OR target_location_id = ?)
                   AND status IN ('pending','assigned','in_progress','partially_putaway','blocked','exception')) open_operations",
            array($brandId, $locationId, $brandId, $locationId, $brandId, $locationId, $locationId)
        );
        return array(
            'on_hand' => (float) ($row['on_hand'] ?? 0),
            'active_children' => (int) ($row['active_children'] ?? 0),
            'open_operations' => (int) ($row['open_operations'] ?? 0),
        );
    }

    private function assertNoLocationCycle(int $brandId, int $locationId, int $parentId): void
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
        if (!in_array($type, array('receiving_staging','zone','bulk_zone','floor_position','yard_position','secure_cage','cold_storage','qc_hold','quarantine'), true)) {
            throw new RuntimeException('This location type requires a valid parent location.');
        }
    }

    private function assertParentChildTypes(string $parent, string $child): void
    {
        $matrix = array(
            'zone' => array('zone','rack','shelf','bin','pallet_position','floor_position','bulk_zone','yard_position','secure_cage','cold_storage','qc_hold','quarantine'),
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

    private function locationPaths(int $brandId): array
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

    private function brandId(array $context): int
    {
        $brandId = (int) ($context['brand_id'] ?? 0);
        if ($brandId <= 0) {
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
