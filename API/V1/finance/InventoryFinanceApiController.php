<?php

namespace APIs\V1\finance;

/**
 * InventoryFinanceApiController
 * Finance API controller for Inventory Finance.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class InventoryFinanceApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'inventory-finance';
    protected $moduleLabel = 'Inventory Finance';
    protected $defaultResource = 'stock-valuations';

    protected $resources = array(
        'stock-valuations' => array('table' => 'finance_inv_stock_valuations', 'label' => 'Stock Valuations'),
        'item-costing' => array('table' => 'finance_inv_item_costing', 'label' => 'Item Costing'),
        'warehouse-stock' => array('table' => 'finance_inv_warehouse_stock', 'label' => 'Warehouse Stock'),
        'movements' => array('table' => 'finance_inv_inventory_movements', 'label' => 'Inventory Movements'),
        'adjustments' => array('table' => 'finance_inv_adjustments', 'label' => 'Inventory Adjustments'),
        'items' => array('table' => 'finance_items', 'label' => 'Finance Items'),
    );
}
