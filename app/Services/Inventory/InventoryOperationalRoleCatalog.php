<?php

namespace App\Services\Inventory;

/**
 * Operational Inventory roles and the permission map the module enforces.
 * Assignable roles are the same keys User Directory and Roles & Permissions store.
 * PHP 7.4 compatible.
 */
class InventoryOperationalRoleCatalog
{
    /**
     * @return array<int,array<string,string>>
     */
    public function assignableRoles()
    {
        return array(
            array(
                'key' => 'inventory_admin',
                'label' => 'Admin',
                'description' => 'Full Inventory control, including settings and user access.',
                'factor_level' => 'admin',
            ),
            array(
                'key' => 'warehouse_manager',
                'label' => 'Warehouse Manager',
                'description' => 'Changes masters, planning, reorder, and reports, and runs the warehouse.',
                'factor_level' => 'manager',
            ),
            array(
                'key' => 'inventory_operator',
                'label' => 'Operator',
                'description' => 'Handles warehouse floor work, receiving and picking. Logistics preparation and gate verification require a separate role.',
                'factor_level' => 'operator',
            ),
            array(
                'key' => 'inventory_recovery_operator',
                'label' => 'Recovery Operator',
                'description' => 'Completes authorized repair and rework tasks. Cannot approve recovery or post write-offs.',
                'factor_level' => 'viewer',
            ),
            array(
                'key' => 'inv_qc',
                'label' => 'QC Inspector',
                'description' => 'Inspects receipts, rejects stock, and releases quarantine.',
                'factor_level' => 'viewer',
            ),
            array(
                'key' => 'inventory_logistics',
                'label' => 'Logistics Coordinator',
                'description' => 'Prepares challans and passes and records returns. Cannot approve, cancel or confirm gate exit.',
                'factor_level' => 'viewer',
            ),
            array(
                'key' => 'inventory_gate_verifier',
                'label' => 'Gate Verifier',
                'description' => 'Verifies approved gate passes and confirms physical goods exit.',
                'factor_level' => 'viewer',
            ),
            array(
                'key' => 'inventory_planner',
                'label' => 'Planner',
                'description' => 'Reviews demand, planning rules, and replenishment suggestions.',
                'factor_level' => 'viewer',
            ),
            array(
                'key' => 'inventory_viewer',
                'label' => 'Viewer',
                'description' => 'Reads the dashboard, stock, and requests. Does not change masters, planning, or reports.',
                'factor_level' => 'viewer',
            ),
            array(
                'key' => 'inventory_requester',
                'label' => 'Requester',
                'description' => 'Creates and follows Inventory requests only.',
                'factor_level' => 'viewer',
            ),
        );
    }

    /**
     * @param array<int,mixed> $roleKeys
     * @return array<string,string>|null
     */
    public function primaryRole(array $roleKeys)
    {
        $rank = $this->levelRank();
        $best = null;
        $bestRank = -1;
        foreach ($this->assignableRoles() as $role) {
            if (!in_array($role['key'], $roleKeys, true)) {
                continue;
            }
            $score = isset($rank[$role['factor_level']]) ? $rank[$role['factor_level']] : 0;
            if ($score > $bestRank) {
                $best = $role;
                $bestRank = $score;
            }
        }
        return $best;
    }

    /**
     * @param string $roleKey
     * @return string
     */
    public function factorLevel($roleKey)
    {
        foreach ($this->assignableRoles() as $role) {
            if ($role['key'] === (string) $roleKey) {
                return $role['factor_level'];
            }
        }
        return 'viewer';
    }

    /**
     * Highest Factor level among the selected operational roles.
     * Unknown keys stay at viewer. Owner is never produced here.
     *
     * @param array<int,mixed> $roleKeys
     * @return string
     */
    public function highestFactorLevel(array $roleKeys)
    {
        $rank = $this->levelRank();
        $best = 'viewer';
        foreach ($roleKeys as $roleKey) {
            $level = $this->factorLevel((string) $roleKey);
            if (isset($rank[$level]) && $rank[$level] > $rank[$best]) {
                $best = $level;
            }
        }
        return $best;
    }

    /**
     * Permission keys this role receives at runtime.
     *
     * @param string $roleKey
     * @return array<int,string>
     */
    public function permissionsFor($roleKey)
    {
        $roleKey = (string) $roleKey;
        $map = $this->permissionMap();
        $compat = $this->compatibilityMap();
        $permissions = array();
        if (isset($map[$roleKey]) && is_array($map[$roleKey])) {
            $permissions = array_merge($permissions, $map[$roleKey]);
        }
        if (isset($compat[$roleKey]) && isset($map[$compat[$roleKey]]) && is_array($map[$compat[$roleKey]])) {
            $permissions = array_merge($permissions, $map[$compat[$roleKey]]);
        }
        return array_values(array_unique($permissions));
    }

    /**
     * @return array<int,array<string,string>>
     */
    public function permissionCatalog()
    {
        $seen = array();
        $catalog = array();
        foreach ($this->permissionMap() as $keys) {
            foreach ($keys as $key) {
                $key = (string) $key;
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $catalog[] = array(
                    'permission_key' => $key,
                    'permission_name' => $this->permissionName($key),
                    'section' => $this->permissionSection($key),
                );
            }
        }
        return $catalog;
    }

    /**
     * Runtime permission map. Keys here are what resolveInventoryPermissions reads.
     *
     * @return array<string,array<int,string>>
     */
    public function permissionMap()
    {
        return array(
            'inwards_manager' => array('inventory.access','inventory.inwards.view','inventory.inwards.manage','inventory.inwards.execute','inventory.inwards.confirm'),
            'inwards_employee' => array('inventory.access','inventory.inwards.view','inventory.inwards.execute'),
            'outwards_manager' => array('inventory.access','inventory.outwards.view','inventory.outwards.manage','inventory.outwards.execute','inventory.outwards.handover'),
            'outwards_employee' => array('inventory.access','inventory.outwards.view','inventory.outwards.execute','inventory.outwards.handover'),
            'inv_admin' => array(
                'inventory.inwards.view',
                'inventory.inwards.manage',
                'inventory.inwards.execute',
                'inventory.inwards.confirm',
                'inventory.outwards.view',
                'inventory.outwards.manage',
                'inventory.outwards.execute',
                'inventory.outwards.handover',
                'inventory.*',
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.requests.create',
                'inventory.requests.approve',
                'inventory.requests.issue',
                'inventory.requests.send_to_procurement',
                'inventory.masters.view',
                'inventory.masters.manage',
                'inventory.masters.items.manage',
                'inventory.masters.categories.manage',
                'inventory.masters.templates.manage',
                'inventory.masters.attributes.manage',
                'inventory.masters.families.manage',
                'inventory.masters.uom.manage',
                'inventory.masters.import',
                'inventory.masters.override_defaults',
                'inventory.foundation.view',
                'inventory.foundation.manage',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.identifier.manage',
                'inventory.bom_readiness.view',
                'inventory.bom_readiness.manage',
                'inventory.item_lookup.view',
                'inventory.warehouse_location.manage',
                'inventory.storage_profile.manage',
                'inventory.storage_profile.assign',
                'inventory.storage_profile.confirm',
                'inventory.storage_profile.override',
                'inventory.stock.view',
                'inventory.stock.stock_in',
                'inventory.stock.stock_out',
                'inventory.stock.transfer',
                'inventory.stock.adjust',
                'inventory.stock.count',
                'inventory.stock.approve_adjustment',
                'inventory.stock.approve_transfer',
                'inventory.qc.inspect',
                'inventory.qc.reject',
                'inventory.qc.quarantine_release',
                'inventory.logistics.view',
                'inventory.logistics.inbound',
                'inventory.logistics.dispatch',
                'inventory.logistics.handover',
                'inventory.logistics.acknowledge',
                'inventory.logistics.gatepass',
                'inventory.logistics.pod',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.putaway.confirm',
                'inventory.item_locator.view',
                'inventory.planning.view',
                'inventory.planning.manage_rules',
                'inventory.planning.send_suggestion',
                'inventory.tracking.view',
                'inventory.tracking.manage',
                'inventory.reports.view',
                'inventory.reports.valuation',
                'inventory.settings.manage',
                'inventory.access_control.manage',
                'inventory.company.manage',
                'inventory.profile.view',
                'inventory.profile.update',
            ),
            'inv_wh_manager' => array(
                'inventory.inwards.view',
                'inventory.inwards.manage',
                'inventory.inwards.execute',
                'inventory.inwards.confirm',
                'inventory.outwards.view',
                'inventory.outwards.manage',
                'inventory.outwards.execute',
                'inventory.outwards.handover',
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.requests.approve',
                'inventory.requests.issue',
                'inventory.masters.view',
                'inventory.masters.manage',
                'inventory.masters.import',
                'inventory.masters.items.manage',
                'inventory.masters.categories.manage',
                'inventory.masters.uom.manage',
                'inventory.masters.templates.manage',
                'inventory.masters.attributes.manage',
                'inventory.masters.families.manage',
                'inventory.foundation.view',
                'inventory.foundation.manage',
                'inventory.bom_readiness.manage',
                'inventory.planning.view',
                'inventory.planning.manage_rules',
                'inventory.planning.send_suggestion',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.identifier.manage',
                'inventory.bom_readiness.view',
                'inventory.item_lookup.view',
                'inventory.warehouse_location.manage',
                'inventory.storage_profile.manage',
                'inventory.storage_profile.assign',
                'inventory.storage_profile.confirm',
                'inventory.storage_profile.override',
                'inventory.stock.view',
                'inventory.stock.stock_in',
                'inventory.stock.stock_out',
                'inventory.stock.transfer',
                'inventory.stock.adjust',
                'inventory.stock.count',
                'inventory.stock.approve_adjustment',
                'inventory.stock.approve_transfer',
                'inventory.tracking.view',
                'inventory.tracking.manage',
                'inventory.logistics.inbound',
                'inventory.logistics.dispatch',
                'inventory.logistics.gatepass',
                'inventory.logistics.pod',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.putaway.confirm',
                'inventory.item_locator.view',
                'inventory.reports.view',
                'inventory.reports.valuation',
            ),
            'inv_operator' => array(
                'inventory.inwards.view',
                'inventory.inwards.execute',
                'inventory.outwards.view',
                'inventory.outwards.execute',
                'inventory.outwards.handover',
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.requests.issue',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.identifier.manage',
                'inventory.item_lookup.view',
                'inventory.stock.view',
                'inventory.stock.stock_in',
                'inventory.stock.stock_out',
                'inventory.stock.transfer',
                'inventory.stock.adjust',
                'inventory.stock.count',
                'inventory.tracking.view',
                'inventory.tracking.manage',
                'inventory.logistics.inbound',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.putaway.confirm',
                'inventory.item_locator.view',
            ),
            'inventory_recovery_operator' => array(
                'inventory.access', 'inventory.profile.view', 'inventory.profile.update',
                'inventory.recovery.repair',
            ),
            'inv_qc' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.item_lookup.view',
                'inventory.qc.inspect',
                'inventory.qc.reject',
                'inventory.qc.quarantine_release',
                'inventory.tracking.view',
                'inventory.logistics.inbound',
                'inventory.putaway.view',
                'inventory.item_locator.view',
            ),
            'inv_logistics' => array(
                'inventory.access', 'inventory.profile.view', 'inventory.profile.update',
                'inventory.logistics.prepare', 'inventory.logistics.return_record',
            ),
            'inventory_gate_verifier' => array(
                'inventory.access', 'inventory.profile.view', 'inventory.profile.update',
                'inventory.logistics.gate_exit',
            ),
            'inv_planner' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.bom_readiness.view',
                'inventory.item_lookup.view',
                'inventory.stock.view',
                'inventory.item_locator.view',
            ),
            'inv_viewer' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.bom_readiness.view',
                'inventory.item_lookup.view',
                'inventory.stock.view',
                'inventory.tracking.view',
                'inventory.item_locator.view',
            ),
            'requester' => array(
                'inventory.access',
                'inventory.requests.view',
                'inventory.requests.create',
            ),
        );
    }

    /**
     * @return array<string,string>
     */
    public function compatibilityMap()
    {
        return array(
            'inventory_admin' => 'inv_admin',
            'inventory_owner' => 'inv_admin',
            'inventory_super_admin' => 'inv_admin',
            'erp_owner' => 'inv_admin',
            'brand_admin' => 'inv_admin',
            'inventory_manager' => 'inv_wh_manager',
            'warehouse_manager' => 'inv_wh_manager',
            'inventory_warehouse_manager' => 'inv_wh_manager',
            'store_keeper' => 'inv_operator',
            'inventory_operator' => 'inv_operator',
            'inventory_auditor' => 'inv_viewer',
            'inventory_viewer' => 'inv_viewer',
            'inventory_logistics' => 'inv_logistics',
            'logistics_coordinator' => 'inv_logistics',
            'inventory_planner' => 'inv_planner',
            'inventory_requester' => 'requester',
            'request_user' => 'requester',
            'receiving_operator' => 'inv_viewer',
            'qc_inspector' => 'inv_viewer',
            'putaway_operator' => 'inv_viewer',
            'picking_operator' => 'inv_viewer',
            'packing_operator' => 'inv_viewer',
            'dispatch_manager' => 'inv_viewer',
        );
    }

    /**
     * @return array<string,int>
     */
    private function levelRank()
    {
        return array(
            'viewer' => 1,
            'operator' => 2,
            'manager' => 3,
            'admin' => 4,
            'owner' => 5,
        );
    }

    /**
     * @param string $key
     * @return string
     */
    private function permissionName($key)
    {
        if ($key === 'inventory.*') {
            return 'All inventory permissions';
        }
        $parts = explode('.', $key);
        $last = (string) end($parts);
        return ucwords(str_replace(array('_', '-'), ' ', $last));
    }

    /**
     * @param string $key
     * @return string
     */
    private function permissionSection($key)
    {
        if ($key === 'inventory.*') {
            return 'Full access';
        }
        $parts = explode('.', $key);
        $section = isset($parts[1]) ? $parts[1] : 'general';
        $labels = array(
            'access' => 'Access',
            'profile' => 'Profile',
            'dashboard' => 'Dashboard',
            'requests' => 'Requests',
            'masters' => 'Masters',
            'foundation' => 'Foundation',
            'storage_profile' => 'Storage',
            'identifier' => 'Identifiers',
            'bom_readiness' => 'BOM readiness',
            'item_lookup' => 'Item lookup',
            'warehouse_location' => 'Warehouses',
            'stock' => 'Stock',
            'qc' => 'Quality',
            'recovery' => 'Damage & Recovery',
            'logistics' => 'Logistics',
            'putaway' => 'Putaway',
            'item_locator' => 'Item locator',
            'planning' => 'Planning',
            'tracking' => 'Tracking',
            'reports' => 'Reports',
            'settings' => 'Settings',
            'access_control' => 'Users and roles',
            'company' => 'Company',
            'inwards' => 'Inwards',
            'outwards' => 'Outwards',
        );
        return isset($labels[$section]) ? $labels[$section] : ucwords(str_replace('_', ' ', $section));
    }
}
