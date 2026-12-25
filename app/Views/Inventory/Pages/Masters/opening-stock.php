<?php
/**
 * Inventory Opening Stock View
 * Place this file in: app/Views/Inventory/Pages/opening-stock.php
 * PHP 7.4.33 compatible.
 */

$masterPageConfig = array(
    'page_key' => 'opening-stock',
    'title' => 'Opening Stock',
    'subtitle' => 'Post initial item quantity into warehouses and automatically create stock voucher, stock ledger and balance rows.',
    'kicker' => 'Stock Setup',
    'icon' => 'archive-restore',
    'row_icon' => 'archive',
    'row_icon_color' => 'green',
    'list_endpoint' => 'opening-stock',
    'save_endpoint' => 'opening-stock/save',
    'toggle_endpoint' => '',
    'add_label' => 'Post Opening Stock',
    'modal_add_title' => 'Post Opening Stock',
    'modal_edit_title' => 'Opening Stock',
    'modal_note' => 'Opening stock posts immediately. Check item, warehouse, quantity and cost before saving.',
    'list_title' => 'Posted Opening Stock',
    'list_note' => 'Opening entries are shown as posted history. Use adjustment vouchers later for corrections.',
    'search_placeholder' => 'Search opening no, item, warehouse or location',
    'search_fields' => array('opening_no', 'item_name', 'item_code', 'sku', 'warehouse_name', 'location_name', 'location_code'),
    'title_field' => 'item_name',
    'subtitle_field' => 'opening_no',
    'badge_field' => 'posting_status',
    'badge_active_value' => 'posted',
    'dropdowns' => true,
    'can_edit' => false,
    'can_toggle' => false,
    'export_name' => 'inventory_opening_stock.csv',
    'filters' => array(
        array(
            'key' => 'warehouse_id',
            'row_key' => 'warehouse_id',
            'source' => 'warehouses',
            'value_key' => 'id',
            'label_fields' => array('warehouse_name', 'warehouse_code'),
            'empty' => 'All warehouses',
        ),
        array(
            'key' => 'item_id',
            'row_key' => 'item_id',
            'source' => 'items',
            'value_key' => 'id',
            'label_fields' => array('item_name', 'item_code'),
            'empty' => 'All items',
        ),
    ),
    'stats' => array(
        array('label' => 'Entries', 'type' => 'count'),
        array('label' => 'Quantity', 'type' => 'sum', 'key' => 'quantity', 'format' => 'qty'),
        array('label' => 'Value', 'type' => 'sum', 'key' => 'total_value', 'format' => 'money'),
        array('label' => 'Posted', 'type' => 'count_by', 'key' => 'posting_status', 'value' => 'posted'),
    ),
    'meta' => array(
        array('label' => 'Warehouse', 'key' => 'warehouse_name'),
        array('label' => 'Location', 'key' => 'location_name'),
        array('label' => 'Qty', 'key' => 'quantity', 'format' => 'qty'),
        array('label' => 'Value', 'key' => 'total_value', 'format' => 'money'),
    ),
    'default_values' => array(
        'quantity' => '1',
        'unit_cost' => '0',
    ),
    'fields' => array(
        array('name' => 'opening_date', 'label' => 'Opening Date', 'type' => 'date', 'required' => true),
        array('name' => 'warehouse_id', 'label' => 'Warehouse', 'type' => 'select', 'required' => true, 'source' => 'warehouses', 'value_key' => 'id', 'label_fields' => array('warehouse_name', 'warehouse_code'), 'empty' => 'Select warehouse'),
        array('name' => 'location_id', 'label' => 'Location', 'type' => 'select', 'source' => 'locations', 'value_key' => 'id', 'label_fields' => array('location_name', 'location_code'), 'empty' => 'No specific location', 'filter_by' => array('source_field' => 'warehouse_id', 'option_field' => 'warehouse_id')),
        array('name' => 'item_id', 'label' => 'Item', 'type' => 'select', 'required' => true, 'source' => 'items', 'value_key' => 'id', 'label_fields' => array('item_name', 'item_code'), 'empty' => 'Select item'),
        array('name' => 'quantity', 'label' => 'Quantity', 'type' => 'number', 'required' => true, 'min' => '0', 'step' => '0.001'),
        array('name' => 'unit_cost', 'label' => 'Unit Cost', 'type' => 'number', 'min' => '0', 'step' => '0.01'),
        array('name' => 'batch_no', 'label' => 'Internal batch number', 'type' => 'text', 'placeholder' => 'Required when the item is batch-controlled'),
        array('name' => 'expiry_date', 'label' => 'Expiry date', 'type' => 'date', 'placeholder' => 'Required when the item is expiry-controlled (future date)'),
        array('name' => 'serials', 'label' => 'Serial numbers', 'type' => 'textarea', 'width' => 'full', 'placeholder' => 'One serial per line. Count must match quantity for serial-controlled items.'),
        array('name' => 'remarks', 'label' => 'Remarks', 'type' => 'textarea', 'width' => 'full', 'placeholder' => 'Optional opening balance note'),
    ),
);

include APPPATH . 'Views/Inventory/Pages/Masters/_master-page.php';
