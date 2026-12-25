<?php
namespace App\Services\Inventory;

/** One policy for Logistics pages, APIs and model actions. PHP 7.4 compatible. */
final class InventoryLogisticsAccess
{
    public static function keys(string $action): array
    {
        $manager = array('inventory.*', 'inventory.outwards.manage');
        $prepare = array('inventory.logistics.prepare');
        $record = array('inventory.logistics.return_record');
        $gate = array('inventory.logistics.gate_exit');
        switch ($action) {
            case 'overview': return array_merge($manager, array('inventory.logistics.view'));
            case 'challans': return array_merge($manager, $prepare, array('inventory.logistics.view'));
            case 'passes': return array_merge($manager, $prepare, $gate, array('inventory.logistics.view'));
            case 'returns': return array_merge($manager, $record, array('inventory.logistics.view'));
            case 'prepare': return array_merge($manager, $prepare);
            case 'record_return': return array_merge($manager, $record);
            case 'exit': return array_merge($manager, $gate);
            case 'approve': case 'cancel': case 'accept_return': return $manager;
            default: return array();
        }
    }
    public static function allows(array $context, string $action): bool
    {
        if (!empty($context['assigned_receiver_only'])) { return false; }
        return (bool) array_intersect((array) ($context['permissions'] ?? array()), self::keys($action));
    }
    public static function operationalOnly(array $roles): bool
    {
        return !empty($roles) && !array_diff($roles, array('inventory_gate_verifier','inventory_logistics','inv_logistics','logistics_coordinator'));
    }
    public static function gateOnly(array $context): bool
    {
        return self::allows($context, 'exit') && !self::allows($context, 'challans');
    }
}
