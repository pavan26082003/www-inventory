<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Warehouse Masters V2 read/workspace contract.
 *
 * Warehouse rows use the Factor brand code and Factor branch code.
 * Stock quantities stay on the same warehouse and location rows.
 * All warehouse/location writes reuse the established guarded putaway model.
 * PHP 7.4 compatible.
 */
class InventoryWarehouseMastersV2Model extends InventoryBaseModel
{
    private function scope(array $context): array
    {
        $brand = $this->scopeBrand($context);
        $branch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($this->brandMissing($brand) || $branch === '' || empty($context['can_access'])) {
            throw new RuntimeException('Select an authorized Inventory company and branch.');
        }
        return array($brand, $branch);
    }

    public function workspace(array $context): array
    {
        list($brand, $branch) = $this->scope($context);
        $warehouses = $this->fetchAll(
            "SELECT w.*,
                (SELECT COUNT(*) FROM inventory_warehouse_locations l
                  WHERE l.brand_id=w.brand_id AND l.branch_id=w.branch_id
                  AND l.warehouse_id=w.id AND l.status<>'archived') location_count,
                (SELECT COUNT(*) FROM inventory_warehouse_locations l
                  WHERE l.brand_id=w.brand_id AND l.branch_id=w.branch_id
                  AND l.warehouse_id=w.id AND l.status='active' AND l.is_receiving_staging=1) receiving_count,
                (SELECT COUNT(*) FROM inventory_warehouse_locations l
                  WHERE l.brand_id=w.brand_id AND l.branch_id=w.branch_id
                  AND l.warehouse_id=w.id AND l.status='active' AND l.is_outbound_staging=1) dispatch_count,
                (SELECT COUNT(*) FROM inventory_warehouse_locations l
                  WHERE l.brand_id=w.brand_id AND l.branch_id=w.branch_id
                  AND l.warehouse_id=w.id AND l.status='active' AND l.is_stock_holding=1
                  AND l.is_pickable=1 AND l.is_quarantine=0 AND l.is_receiving_staging=0
                  AND l.is_outbound_staging=0) storage_count
             FROM inventory_warehouses w
             WHERE w.brand_id=? AND w.branch_id=? AND w.status<>'archived'
             ORDER BY w.is_default DESC,w.warehouse_name ASC,w.id ASC",
            array($brand, $branch)
        );
        $canonicalBrand = trim((string) ($context['canonical_brand_id'] ?? ''));
        $employees = array();
        // The local employee directory is a cache/assignment, not an identity authority.
        if ($canonicalBrand !== '') {
            $employees = $this->fetchAll(
                "SELECT factor_user_id, first_name, last_name
                 FROM inventory_employees
                 WHERE brand_id=? AND branch_id=? AND status='active'
                 ORDER BY first_name,last_name",
                array($canonicalBrand, $branch)
            );
        }
        $managers = array();
        foreach ($employees as $person) {
            $userId = (int) $person['factor_user_id'];
            $name = trim((string) $person['first_name'] . ' ' . (string) $person['last_name']);
            $managers[$userId] = $name !== '' ? $name : ('Employee #' . $userId);
        }
        $readyCount = 0;
        $activeCount = 0;
        foreach ($warehouses as &$warehouse) {
            $warehouse['branch_name'] = (string) ($context['branch_name'] ?? $branch);
            $warehouse['manager_name'] = $managers[(int) ($warehouse['manager_user_id'] ?? 0)] ?? '';
            $warehouse['ready'] = (string) $warehouse['status'] === 'active'
                && (int) $warehouse['receiving_count'] === 1
                && (int) $warehouse['dispatch_count'] === 1
                && (int) $warehouse['storage_count'] > 0;
            if ((string) $warehouse['status'] === 'active') {
                $activeCount++;
            }
            if ($warehouse['ready']) {
                $readyCount++;
            }
        }
        unset($warehouse);

        $locations = $this->fetchAll(
            "SELECT l.*,w.warehouse_name,w.warehouse_code,p.location_name AS parent_name,
                COALESCE((SELECT SUM(sb.quantity_on_hand) FROM inventory_stock_balances sb
                  WHERE sb.brand_id=l.brand_id AND sb.branch_id=l.branch_id
                  AND sb.location_id=l.id AND sb.status='active'),0) AS on_hand_quantity
             FROM inventory_warehouse_locations l
             JOIN inventory_warehouses w ON w.id=l.warehouse_id AND w.brand_id=l.brand_id AND w.branch_id=l.branch_id
             LEFT JOIN inventory_warehouse_locations p ON p.id=l.parent_id AND p.brand_id=l.brand_id
             WHERE l.brand_id=? AND l.branch_id=? AND l.status<>'archived'
             ORDER BY w.warehouse_name,l.location_code,l.id",
            array($brand, $branch)
        );
        $summary = array(
            'warehouses' => count($warehouses),
            'active_warehouses' => $activeCount,
            'locations' => count($locations),
            'ready_warehouses' => $readyCount,
        );
        $managerOptions = array();
        foreach ($managers as $id => $name) {
            $managerOptions[] = array('id' => (int) $id, 'name' => $name);
        }
        return array(
            'summary' => $summary,
            'warehouses' => $warehouses,
            'locations' => $locations,
            'managers' => $managerOptions,
            'branch' => array('id' => $branch, 'name' => (string) ($context['branch_name'] ?? $branch)),
        );
    }

    public function saveWarehouse(array $context, array $payload): array
    {
        list($brand, $branch) = $this->scope($context);
        $payload['branch_id'] = $branch; // Never trust client-selected tenant scope.
        $name = trim((string) ($payload['warehouse_name'] ?? ''));
        $code = strtoupper(trim((string) ($payload['warehouse_code'] ?? '')));
        if ($name === '' || mb_strlen($name) > 180) {
            throw new RuntimeException('Warehouse name is required (maximum 180 characters).');
        }
        if ($code !== '' && (strlen($code) > 100 || !preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $code))) {
            throw new RuntimeException('Warehouse code must contain only letters, numbers, dots, hyphens or underscores.');
        }
        $managerId = (int) ($payload['manager_user_id'] ?? 0);
        if ($managerId > 0) {
            $canonical = (string) ($context['canonical_brand_id'] ?? '');
            $row = $this->fetchOne(
                "SELECT factor_user_id FROM inventory_employees
                 WHERE brand_id=? AND branch_id=? AND factor_user_id=? AND status='active' LIMIT 1",
                array($canonical, $branch, $managerId)
            );
            if (!$row) {
                $oldId = (int) ($payload['id'] ?? 0);
                $old = $oldId > 0 ? $this->fetchOne(
                    'SELECT manager_user_id FROM inventory_warehouses WHERE id=? AND brand_id=? AND branch_id=? LIMIT 1',
                    array($oldId, $brand, $branch)
                ) : array();
                if ((int) ($old['manager_user_id'] ?? 0) !== $managerId) {
                    throw new RuntimeException('Select an active Inventory employee from this branch as manager.');
                }
            }
        }
        return (new InventoryWarehousePutawayModel($this->db))->saveWarehouse($context, $payload);
    }

    public function saveLocation(array $context, array $payload): array
    {
        $this->scope($context);
        $name = trim((string) ($payload['location_name'] ?? ''));
        $code = strtoupper(trim((string) ($payload['location_code'] ?? '')));
        if ($name === '' || mb_strlen($name) > 180) {
            throw new RuntimeException('Location name is required (maximum 180 characters).');
        }
        if ($code !== '' && (strlen($code) > 100 || !preg_match('/^[A-Z0-9][A-Z0-9._-]*$/', $code))) {
            throw new RuntimeException('Location code must contain only letters, numbers, dots, hyphens or underscores.');
        }
        if (isset($payload['capacity_quantity']) && $payload['capacity_quantity'] !== '') {
            if (!is_numeric($payload['capacity_quantity']) || (float) $payload['capacity_quantity'] < 0) {
                throw new RuntimeException('Location capacity cannot be negative or nonnumeric.');
            }
        }

        return (new InventoryWarehousePutawayModel($this->db))->saveLocation($context, $payload);
    }

    public function toggleWarehouse(array $context, int $id): array
    {
        $this->scope($context);
        return (new InventoryWarehousePutawayModel($this->db))->toggleWarehouse($context, $id);
    }

    public function initializeStaging(array $context, int $id): array
    {
        $this->scope($context);
        return (new InventoryWarehousePutawayModel($this->db))->initializeStaging($context, $id);
    }

    public function toggleLocation(array $context, int $id): array
    {
        $this->scope($context);
        return (new InventoryWarehousePutawayModel($this->db))->toggleLocation($context, $id);
    }
}
