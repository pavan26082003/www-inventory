<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Owns the system-managed staging and restricted recovery locations.
 * These locations are operational infrastructure, not user-configured masters.
 * PHP 7.4 compatible.
 */
class InventoryWarehouseSystemLocationService extends InventoryBaseModel
{
    public function ensureForWarehouse(array $context, int $warehouseId): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = (int) ($context['user_id'] ?? 0);
        if ($this->brandMissing($brandId) || $warehouseId <= 0) {
            throw new RuntimeException('Brand and warehouse are required for system staging.');
        }
        if (!$this->hasOutboundStagingColumn()) {
            throw new RuntimeException('Apply the simplified Inventory master cleanup SQL patch before saving warehouses.');
        }

        $warehouse = $this->fetchOne(
            "SELECT id, brand_id, branch_id, warehouse_code, status
             FROM inventory_warehouses
             WHERE id = ? AND brand_id = ? AND status <> 'archived' LIMIT 1",
            array($warehouseId, $brandId)
        );
        if (empty($warehouse)) {
            throw new RuntimeException('Warehouse was not found for system staging.');
        }

        $this->beginTransaction();
        try {
            $warehouse = $this->fetchOne("SELECT id,brand_id,branch_id,status FROM inventory_warehouses WHERE id=? AND brand_id=? AND status='active' FOR UPDATE",array($warehouseId,$brandId));
            if (!$warehouse) throw new RuntimeException('An active warehouse is required.');
            $receivingId = $this->ensureLocation($warehouse, 'receiving', $userId);
            $outboundId = $this->ensureLocation($warehouse, 'outbound', $userId);
            if ($receivingId === $outboundId) {
                throw new RuntimeException('Inbound and outbound staging must use separate locations.');
            }
            $restricted = $this->ensureRestrictedInTransaction($warehouse, $userId);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }

        return array_merge(array(
            'warehouse_id' => $warehouseId,
            'receiving_location_id' => $receivingId,
            'outbound_location_id' => $outboundId,
        ), $restricted);
    }

    public function stagingForWarehouse(string $brandId, int $warehouseId): array
    {
        if (!$this->hasOutboundStagingColumn()) {
            return array();
        }
        return $this->fetchOne(
            "SELECT
                MAX(CASE WHEN is_receiving_staging = 1 AND status = 'active' THEN id END) AS receiving_location_id,
                MAX(CASE WHEN is_outbound_staging = 1 AND status = 'active' THEN id END) AS outbound_location_id,
                SUM(is_receiving_staging = 1 AND status = 'active') AS receiving_count,
                SUM(is_outbound_staging = 1 AND status = 'active') AS outbound_count
             FROM inventory_warehouse_locations
             WHERE brand_id = ? AND warehouse_id = ? AND status <> 'archived'",
            array($brandId, $warehouseId)
        );
    }

    private function ensureLocation(array $warehouse, string $purpose, int $userId): int
    {
        $brandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($warehouse['brand_id'] ?? '');
        $warehouseId = (int) $warehouse['id'];
        $branchId = \App\Services\ERP\FactorBranchId::normalize($warehouse['branch_id'] ?? '');
        $flag = $purpose === 'receiving' ? 'is_receiving_staging' : 'is_outbound_staging';
        $existing = $this->fetchAll(
            "SELECT id, status FROM inventory_warehouse_locations
             WHERE brand_id = ? AND warehouse_id = ? AND {$flag} = 1 AND status <> 'archived'
             ORDER BY status = 'active' DESC, id ASC FOR UPDATE",
            array($brandId, $warehouseId)
        );
        if (!empty($existing)) {
            $id = (int) $existing[0]['id'];
            if ((string) $existing[0]['status'] !== 'active') {
                $this->updateRows('inventory_warehouse_locations', array(
                    'status' => 'active',
                    'is_stock_holding' => 1,
                    'is_pickable' => 0,
                    'is_putaway_enabled' => 0,
                    'updated_by_user_id' => $userId ?: null,
                ), array('id' => $id, 'brand_id' => $brandId));
            }
            return $id;
        }

        $codePrefix = $purpose === 'receiving' ? 'SYS-IN-' : 'SYS-OUT-';
        $name = $purpose === 'receiving' ? 'System Inbound Staging' : 'System Outbound Staging';
        $type = $purpose === 'receiving' ? 'receiving_staging' : 'outbound_staging';
        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: null,
            'warehouse_id' => $warehouseId,
            'parent_id' => null,
            'location_type' => $type,
            'location_code' => $codePrefix . $warehouseId,
            'location_name' => $name,
            'is_stock_holding' => 1,
            'is_receiving_staging' => $purpose === 'receiving' ? 1 : 0,
            'is_outbound_staging' => $purpose === 'outbound' ? 1 : 0,
            'is_qc_hold' => 0,
            'is_quarantine' => 0,
            'is_pickable' => 0,
            'is_putaway_enabled' => 0,
            'status' => 'active',
            'created_by_user_id' => $userId ?: null,
            'updated_by_user_id' => $userId ?: null,
            'created_at' => $this->now(),
        );
        $id = $this->insertRow('inventory_warehouse_locations', $data);
        if ($id <= 0) {
            throw new RuntimeException('Unable to create the ' . $purpose . ' system staging location.');
        }
        $this->addInventoryAuditLog(array(
            'brand_id' => $brandId,
            'branch_id' => $branchId ?: null,
            'user_id' => $userId ?: null,
            'action_key' => 'inventory.system_staging.created',
            'record_table' => 'inventory_warehouse_locations',
            'record_id' => $id,
            'new_data' => array('purpose' => $purpose, 'warehouse_id' => $warehouseId),
        ));
        return $id;
    }

    /** Called only while the warehouse row is locked in a caller-owned transaction. */
    public function ensureRestrictedInTransaction(array $warehouse, int $userId): array
    {
        $brand = (string) $warehouse['brand_id'];
        $branch = (string) $warehouse['branch_id'];
        $id = (int) $warehouse['id'];
        if ($id <= 0 || $this->brandMissing($brand) || $branch === '') {
            throw new RuntimeException('Warehouse identity is required for recovery locations.');
        }
        $definitions = array(
            'quarantine' => array('SYS-QUAR-', 'System Quarantine / Damaged Goods', 'quarantine', 1, 0),
            'qc' => array('SYS-QC-', 'System Quality Check', 'qc_hold', 0, 1),
            'repair' => array('SYS-REP-', 'System Repair & Recovery', 'repair_hold', 0, 1),
        );
        $result = array();
        foreach ($definitions as $purpose => $definition) {
            list($prefix, $name, $type, $quarantine, $qc) = $definition;
            $code = $prefix . $id;
            // Reuse a compatible active location. Never reactivate archived history.
            $existing = $this->fetchOne(
                "SELECT id FROM inventory_warehouse_locations WHERE brand_id=? AND branch_id=? AND warehouse_id=?
                 AND status='active' AND location_type=? AND is_stock_holding=1 AND is_pickable=0
                 AND is_putaway_enabled=0 AND is_receiving_staging=0 AND is_outbound_staging=0
                 AND is_quarantine=? AND is_qc_hold=? ORDER BY (location_code=?) DESC,id ASC LIMIT 1 FOR UPDATE",
                array($brand,$branch,$id,$type,$quarantine,$qc,$code)
            );
            if ($existing) {
                $result[$purpose . '_location_id'] = (int) $existing['id'];
                continue;
            }
            if ($this->fetchOne('SELECT id FROM inventory_warehouse_locations WHERE brand_id=? AND warehouse_id=? AND location_code=? LIMIT 1 FOR UPDATE',array($brand,$id,$code))) {
                throw new RuntimeException('Reserved recovery location code ' . $code . ' already exists with incompatible settings. Review it before retrying.');
            }
            $locationId = $this->insertRow('inventory_warehouse_locations', array(
                'brand_id'=>$brand,'branch_id'=>$branch,'warehouse_id'=>$id,'parent_id'=>null,
                'location_type'=>$type,'location_code'=>$code,'location_name'=>$name,
                'is_stock_holding'=>1,'is_receiving_staging'=>0,'is_outbound_staging'=>0,
                'is_quarantine'=>$quarantine,'is_qc_hold'=>$qc,'is_pickable'=>0,'is_putaway_enabled'=>0,
                'status'=>'active','created_by_user_id'=>$userId ?: null,'updated_by_user_id'=>$userId ?: null,
                'created_at'=>$this->now()
            ));
            if ($locationId <= 0 || !$this->addInventoryAuditLog(array(
                'brand_id'=>$brand,'branch_id'=>$branch,'user_id'=>$userId ?: null,
                'action_key'=>'inventory.recovery_location.created','record_table'=>'inventory_warehouse_locations',
                'record_id'=>$locationId,'new_data'=>array('purpose'=>$purpose,'warehouse_id'=>$id)
            ))) throw new RuntimeException('Unable to provision or audit the ' . $purpose . ' location.');
            $result[$purpose . '_location_id'] = $locationId;
        }
        return $result;
    }

    public static function isSystemRecoveryCode(string $code): bool
    {
        return preg_match('/^SYS-(QUAR|QC|REP)-[0-9]+$/i', $code) === 1;
    }

    private function hasOutboundStagingColumn(): bool
    {
        $result = $this->db->query("SHOW COLUMNS FROM inventory_warehouse_locations LIKE 'is_outbound_staging'");
        if (!$result) {
            return false;
        }
        $exists = $result->num_rows > 0;
        $result->free();
        return $exists;
    }
}
