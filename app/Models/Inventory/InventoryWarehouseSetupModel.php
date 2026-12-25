<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Simplified Warehouse Master facade.
 *
 * User-managed data is limited to warehouses and physical locations. Inbound
 * and outbound staging are maintained as system locations through direct flags.
 * PHP 7.4 compatible.
 */
class InventoryWarehouseSetupModel extends InventoryBaseModel
{
    private const STRUCTURAL_TYPES = array(
        'floor_position', 'zone', 'rack', 'shelf', 'bin', 'pallet_position'
    );

    public function workspace(array $context): array
    {
        $brandId = $this->brandId($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $warehouses = $this->fetchAll(
            "SELECT w.*,
                    COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.first_name,''), ' ', COALESCE(u.last_name,''))), ''), u.email, CONCAT('User #', u.id)) AS manager_name,
                    u.email AS manager_email,
                    (SELECT COUNT(*) FROM inventory_warehouse_locations l
                     WHERE l.brand_id=w.brand_id AND l.warehouse_id=w.id
                       AND l.status <> 'archived'
                       AND l.is_receiving_staging=0 AND l.is_outbound_staging=0) AS location_count,
                    (SELECT COUNT(*) FROM inventory_warehouse_locations l
                     WHERE l.brand_id=w.brand_id AND l.warehouse_id=w.id
                       AND l.status='active' AND l.is_receiving_staging=1) AS receiving_staging_count,
                    (SELECT COUNT(*) FROM inventory_warehouse_locations l
                     WHERE l.brand_id=w.brand_id AND l.warehouse_id=w.id
                       AND l.status='active' AND l.is_outbound_staging=1) AS outbound_staging_count,
                    COALESCE((SELECT SUM(sb.quantity_on_hand) FROM inventory_stock_balances sb
                              WHERE sb.brand_id=w.brand_id AND sb.warehouse_id=w.id AND sb.status='active'),0) AS quantity_on_hand,
                    COALESCE((SELECT SUM(sb.available_quantity) FROM inventory_stock_balances sb
                              WHERE sb.brand_id=w.brand_id AND sb.warehouse_id=w.id AND sb.status='active'),0) AS available_quantity
             FROM inventory_warehouses w
             LEFT JOIN " . \App\Services\ERP\FactorSchema::name() . ".users u ON u.id=w.manager_user_id
             WHERE w.brand_id=? AND w.branch_id=? AND w.status <> 'archived'
             ORDER BY w.is_default DESC, w.warehouse_name, w.id",
            array($brandId, $branchId)
        );
        $branchName = '';
        $branchResult = (new \App\Services\ERP\ErpOrganizationService())->getBranch((int) ($context['user_id'] ?? 0), $branchId);
        if (!empty($branchResult['ok'])) {
            $branchName = (string) ($branchResult['data']['branch_name'] ?? '');
        }
        foreach ($warehouses as &$warehouseRow) {
            $warehouseRow['branch_code'] = '';
            $warehouseRow['branch_name'] = $branchName;
        }
        unset($warehouseRow);

        $summary = array(
            'warehouses' => count($warehouses),
            'operational' => 0,
            'setup_required' => 0,
            'active_locations' => 0,
        );
        foreach ($warehouses as &$warehouse) {
            $hasStages = (int) ($warehouse['receiving_staging_count'] ?? 0) === 1
                && (int) ($warehouse['outbound_staging_count'] ?? 0) === 1;
            $warehouse['operational_status'] = (string) ($warehouse['status'] ?? '') === 'active' && $hasStages
                ? 'operational'
                : 'setup_required';
            $warehouse['setup_state'] = $warehouse['operational_status'];
            $warehouse['setup_state_label'] = $hasStages ? 'Operational' : 'System staging required';
            $warehouse['setup_state_tone'] = $hasStages ? 'success' : 'warning';
            $warehouse['default_staging'] = array(
                'receiving_ready' => (int) ($warehouse['receiving_staging_count'] ?? 0) === 1,
                'outbound_ready' => (int) ($warehouse['outbound_staging_count'] ?? 0) === 1,
            );
            $summary['active_locations'] += (int) ($warehouse['location_count'] ?? 0);
            if ($warehouse['operational_status'] === 'operational') {
                $summary['operational']++;
            } else {
                $summary['setup_required']++;
            }
        }
        unset($warehouse);

        return array(
            'summary' => $summary,
            'warehouses' => $warehouses,
            'branches' => $branchName === '' ? array() : array(array(
                'id' => $branchId,
                'branch_code' => '',
                'branch_name' => $branchName,
                'city' => (string) ($branchResult['data']['city'] ?? ''),
                'status' => 'active',
            )),
            'managers' => $this->listInventoryFactorManagers($context),
            'structural_types' => self::STRUCTURAL_TYPES,
        );
    }

    public function warehouseDetail(array $context, int $warehouseId): array
    {
        if ($warehouseId <= 0) {
            throw new RuntimeException('Warehouse is required.');
        }
        $workspace = $this->workspace($context);
        $warehouse = array();
        foreach ($workspace['warehouses'] as $row) {
            if ((int) ($row['id'] ?? 0) === $warehouseId) {
                $warehouse = $row;
                break;
            }
        }
        if (empty($warehouse)) {
            throw new RuntimeException('Warehouse not found in the active brand.');
        }

        $locations = (new InventoryWarehousePutawayModel($this->db))->listLocations(
            $context,
            array('warehouse_id' => $warehouseId, 'status' => 'all')
        );
        foreach ($locations as &$location) {
            $location['structural_type'] = $this->simpleLocationType((string) ($location['location_type'] ?? ''));
            $location['is_default_staging'] = (
                (int) ($location['is_receiving_staging'] ?? 0) === 1
                || (int) ($location['is_outbound_staging'] ?? 0) === 1
            ) ? 1 : 0;
            $location['default_staging_route'] = (int) ($location['is_receiving_staging'] ?? 0) === 1
                ? 'receiving_stage'
                : ((int) ($location['is_outbound_staging'] ?? 0) === 1 ? 'outbound_stage' : '');
        }
        unset($location);

        $stock = $this->fetchAll(
            "SELECT sb.id, sb.location_id, sb.item_id, sb.quantity_on_hand,
                    sb.reserved_quantity, sb.available_quantity,
                    i.item_code, i.sku, i.item_name, u.unit_short_name,
                    l.location_code, l.location_name
             FROM inventory_stock_balances sb
             INNER JOIN inventory_items i ON i.id=sb.item_id AND i.brand_id=sb.brand_id
             LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id
             LEFT JOIN inventory_warehouse_locations l ON l.id=sb.location_id AND l.brand_id=sb.brand_id
             WHERE sb.brand_id=? AND sb.warehouse_id=? AND sb.status='active'
             ORDER BY sb.available_quantity DESC, i.item_name LIMIT 250",
            array($this->brandId($context), $warehouseId)
        );
        $activity = $this->fetchAll(
            "SELECT sl.id, sl.location_id, sl.movement_date, sl.movement_type,
                    sl.reference_type, sl.reference_id, sl.quantity_in, sl.quantity_out,
                    sl.balance_after, sl.remarks, i.item_code, i.item_name,
                    l.location_code, l.location_name
             FROM inventory_stock_ledger sl
             INNER JOIN inventory_items i ON i.id=sl.item_id AND i.brand_id=sl.brand_id
             LEFT JOIN inventory_warehouse_locations l ON l.id=sl.location_id AND l.brand_id=sl.brand_id
             WHERE sl.brand_id=? AND sl.warehouse_id=?
             ORDER BY sl.movement_date DESC, sl.id DESC LIMIT 100",
            array($this->brandId($context), $warehouseId)
        );

        return array(
            'warehouse' => $warehouse,
            'locations' => $locations,
            'stock' => $stock,
            'activity' => $activity,
            'default_staging' => $warehouse['default_staging'],
            'structural_types' => self::STRUCTURAL_TYPES,
        );
    }

    public function saveWarehouse(array $context, array $payload): array
    {
        unset(
            $payload['capabilities'],
            $payload['data_classification'],
            $payload['review_state'],
            $payload['review_notes'],
            $payload['operational_status']
        );

        // Compatibility with the simplified UI used before warehouse_type was
        // posted directly. Keep accepting purpose without letting it silently
        // fall back to "main" on an edit.
        if (!isset($payload['warehouse_type']) && isset($payload['purpose'])) {
            $purpose = trim((string) $payload['purpose']);
            $payload['warehouse_type'] = $purpose === 'production'
                ? 'production'
                : ($purpose === 'returns' ? 'returns' : 'main');
        }

        $brandId = $this->brandId($context);
        $warehouseId = (int) ($payload['id'] ?? 0);
        if ($warehouseId > 0) {
            $existing = $this->fetchOne(
                'SELECT * FROM inventory_warehouses WHERE brand_id=? AND id=? LIMIT 1',
                array($brandId, $warehouseId)
            );
            if (empty($existing)) {
                throw new RuntimeException('Warehouse not found in the active brand.');
            }

            // The simplified form intentionally exposes only basic facility
            // fields. Preserve everything it does not submit instead of
            // clearing manager/contact/default/status metadata during edits.
            foreach (array(
                'warehouse_type', 'manager_user_id', 'email', 'phone',
                'address_line2', 'city', 'state', 'country', 'pincode',
                'is_default', 'status'
            ) as $key) {
                if (!array_key_exists($key, $payload)) {
                    $payload[$key] = $existing[$key] ?? null;
                }
            }
        }

        $result = (new InventoryWarehousePutawayModel($this->db))->saveWarehouse($context, $payload);
        $warehouseId = (int) ($result['id'] ?? 0);
        if ($warehouseId <= 0) {
            throw new RuntimeException('Warehouse could not be saved.');
        }

        // Warehouse persistence has already succeeded at this point. Staging
        // provisioning is operational follow-up; do not turn a committed save
        // into a false failure if that follow-up needs attention.
        if ((string) ($payload['status'] ?? 'active') === 'active') {
            try {
                $result['system_staging'] = (new InventoryWarehouseSystemLocationService($this->db))
                    ->ensureForWarehouse($context, $warehouseId);
            } catch (\Throwable $e) {
                $result['staging_warning'] = $e->getMessage();
            }
        }
        $row = $this->fetchOne(
            'SELECT warehouse_code, warehouse_name, warehouse_type, status FROM inventory_warehouses WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $warehouseId)
        );
        return array_merge($result, $row);
    }

    public function toggleWarehouse(array $context, int $warehouseId): array
    {
        $result = (new InventoryWarehousePutawayModel($this->db))->toggleWarehouse($context, $warehouseId);
        if ((string) ($result['status'] ?? '') === 'active') {
            $result['system_staging'] = (new InventoryWarehouseSystemLocationService($this->db))
                ->ensureForWarehouse($context, $warehouseId);
        }
        return $result;
    }

    public function saveLocation(array $context, array $payload): array
    {
        $brandId = $this->brandId($context);
        $id = (int) ($payload['id'] ?? 0);
        if ($id > 0) {
            $existing = $this->fetchOne(
                "SELECT is_receiving_staging, is_outbound_staging
                 FROM inventory_warehouse_locations WHERE brand_id=? AND id=? LIMIT 1",
                array($brandId, $id)
            );
            if (empty($existing)) {
                throw new RuntimeException('Location not found in the active brand.');
            }
            if ((int) ($existing['is_receiving_staging'] ?? 0) === 1
                || (int) ($existing['is_outbound_staging'] ?? 0) === 1) {
                throw new RuntimeException('System staging locations are maintained automatically and cannot be edited as master locations.');
            }
        }

        $type = $this->normaliseLocationType((string) ($payload['structural_type'] ?? ($payload['location_type'] ?? '')));
        if (!in_array($type, self::STRUCTURAL_TYPES, true)) {
            throw new RuntimeException('Location type must be Floor, Zone, Rack, Shelf, Bin or Pallet.');
        }
        $payload['location_type'] = $type;
        unset(
            $payload['structural_type'],
            $payload['roles'],
            $payload['location_profile_id'],
            $payload['data_classification'],
            $payload['review_state'],
            $payload['review_notes']
        );
        return (new InventoryWarehousePutawayModel($this->db))->saveLocation($context, $payload);
    }

    private function normaliseLocationType(string $type): string
    {
        $type = strtolower(trim($type));
        $map = array(
            'floor' => 'floor_position',
            'storage' => 'floor_position',
            'storage_area' => 'floor_position',
            'pallet' => 'pallet_position',
        );
        return $map[$type] ?? $type;
    }

    private function simpleLocationType(string $type): string
    {
        if (in_array($type, self::STRUCTURAL_TYPES, true)) {
            return $type;
        }
        if (in_array($type, array('bulk_zone', 'yard_position'), true)) {
            return 'floor_position';
        }
        return $type;
    }

    private function brandId(array $context): string
    {
        $brandId = $this->scopeBrand($context);
        if ($this->brandMissing($brandId)) {
            throw new RuntimeException('Brand context is required.');
        }
        return $brandId;
    }

    private function listInventoryFactorManagers(array $context): array
    {
        $brandId = $this->brandId($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $canonicalBrandId = \App\Services\ERP\CanonicalBrandId::code($brandId);
        if ($canonicalBrandId === '') {
            return array();
        }
        return (new \App\Services\Inventory\InventoryModuleGrantService())->usersForBranch($canonicalBrandId, $branchId);
    }
}
