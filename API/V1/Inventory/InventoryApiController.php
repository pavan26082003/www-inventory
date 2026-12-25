<?php

namespace Api\V1\Inventory;

use App\Controllers\Inventory\InventoryBaseController;

/**
 * InventoryApiController
 *
 * Starter API controller for Inventory module.
 * Returns JSON only.
 * PHP 7.4.33 compatible.
 */
class InventoryApiController extends InventoryBaseController
{
    public function health()
    {
        return $this->inventoryJsonSuccess(array(
            'module' => 'inventory',
            'status' => 'ok',
            'php_version_target' => '7.4.33',
            'timestamp' => date('Y-m-d H:i:s'),
        ), 'Inventory API is running.');
    }

    public function bootstrap()
    {
        return $this->inventoryJsonSuccess(array(
            'context' => $this->getInventoryContext(),
            'sidebar' => $this->getBootstrapSidebar(),
        ), 'Inventory bootstrap loaded.');
    }

    private function getBootstrapSidebar(): array
    {
        return array(
            array(
                'key' => 'dashboard',
                'title' => 'Dashboard',
                'icon' => 'layout-dashboard',
                'page' => 'dashboard',
            ),
            array(
                'key' => 'stock-management',
                'title' => 'Stock Management',
                'icon' => 'boxes',
                'children' => array(
                    array('title' => 'Items', 'page' => 'items'),
                    array('title' => 'Categories', 'page' => 'categories'),
                    array('title' => 'Units', 'page' => 'units'),
                    array('title' => 'Opening Stock', 'page' => 'opening-stock'),
                    array('title' => 'Stock Ledger', 'page' => 'stock-ledger'),
                ),
            ),
            array(
                'key' => 'warehouse-management',
                'title' => 'Warehouse Management',
                'icon' => 'warehouse',
                'children' => array(
                    array('title' => 'Warehouses', 'page' => 'warehouses'),
                    array('title' => 'Zones / Racks / Bins', 'page' => 'zones-racks-bins'),
                    array('title' => 'Warehouse Stock', 'page' => 'warehouse-stock'),
                ),
            ),
        );
    }
}
