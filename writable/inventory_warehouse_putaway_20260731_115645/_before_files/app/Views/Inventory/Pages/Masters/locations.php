<?php
/**
 * Inventory Zones / Racks / Bins View
 * Place this file in: app/Views/Inventory/Pages/Masters/locations.php
 * PHP 7.4.33 compatible.
 */

$masterPageConfig = array(
    'page_key' => 'locations',
    'title' => 'Zones / Racks / Bins',
    'subtitle' => 'Create the physical warehouse hierarchy used by putaway, picking, transfers, counts and stock lookup.',
    'kicker' => 'Setup / Masters',
    'icon' => 'map-pinned',
    'row_icon' => 'map-pin',
    'row_icon_color' => 'blue',
    'list_endpoint' => 'locations',
    'save_endpoint' => 'locations/save',
    'toggle_endpoint' => 'locations/toggle',
    'add_label' => 'Add Location',
    'modal_add_title' => 'Add Location',
    'modal_edit_title' => 'Edit Location',
    'modal_note' => 'Create zones first, then racks under zones, then bins under racks. Parent list is filtered by selected warehouse.',
    'list_title' => 'Location Tree',
    'list_note' => 'Locations are used by warehouse stock, opening stock, transfers, physical count and item issue posting.',
    'search_placeholder' => 'Search location code, name, warehouse, zone, rack or bin',
    'search_fields' => array('location_name', 'location_code', 'location_type', 'warehouse_name', 'warehouse_code', 'zone_name', 'rack_name', 'bin_name', 'parent_name'),
    'title_field' => 'location_name',
    'subtitle_field' => 'location_code',
    'badge_field' => 'status',
    'dropdowns' => true,
    'export_name' => 'inventory_locations.csv',
    'filters' => array(
        array(
            'key' => 'warehouse_id',
            'row_key' => 'warehouse_id',
            'empty' => 'All warehouses',
            'source' => 'warehouses',
            'value_key' => 'id',
            'label_fields' => array('warehouse_name', 'warehouse_code'),
        ),
        array(
            'key' => 'location_type',
            'row_key' => 'location_type',
            'empty' => 'All location types',
            'options' => array(
                'zone' => 'Zone',
                'rack' => 'Rack',
                'bin' => 'Bin',
                'shelf' => 'Shelf',
                'floor_area' => 'Floor Area',
                'cold_storage' => 'Cold Storage',
            ),
        ),
        array(
            'key' => 'status',
            'row_key' => 'status',
            'empty' => 'All status',
            'options' => array(
                'active' => 'Active',
                'inactive' => 'Inactive',
                'blocked' => 'Blocked',
            ),
        ),
    ),
    'stats' => array(
        array('label' => 'Locations', 'type' => 'count'),
        array('label' => 'Zones', 'type' => 'count_by', 'key' => 'location_type', 'value' => 'zone'),
        array('label' => 'Racks', 'type' => 'count_by', 'key' => 'location_type', 'value' => 'rack'),
        array('label' => 'Bins', 'type' => 'count_by', 'key' => 'location_type', 'value' => 'bin'),
    ),
    'meta' => array(
        array('label' => 'Warehouse', 'key' => 'warehouse_name'),
        array('label' => 'Type', 'key' => 'location_type'),
        array('label' => 'Parent', 'key' => 'parent_name'),
        array('label' => 'Capacity', 'key' => 'capacity_qty', 'format' => 'qty'),
        array('label' => 'Zone', 'key' => 'zone_name'),
        array('label' => 'Rack', 'key' => 'rack_name'),
        array('label' => 'Bin', 'key' => 'bin_name'),
    ),
    'default_values' => array(
        'status' => 'active',
        'location_type' => 'bin',
        'capacity_qty' => '0',
    ),
    'fields' => array(
        array('name' => 'warehouse_id', 'label' => 'Warehouse', 'type' => 'select', 'required' => true, 'source' => 'warehouses', 'value_key' => 'id', 'label_fields' => array('warehouse_name', 'warehouse_code'), 'empty' => 'Select warehouse'),
        array('name' => 'parent_id', 'label' => 'Parent Location', 'type' => 'select', 'source' => 'locations', 'value_key' => 'id', 'label_fields' => array('location_name', 'location_code', 'location_type'), 'empty' => 'No parent / root location', 'filter_by' => array('source_field' => 'warehouse_id', 'option_field' => 'warehouse_id')),
        array('name' => 'location_type', 'label' => 'Location Type', 'type' => 'select', 'required' => true, 'empty' => 'Select type', 'options' => array(
            'zone' => 'Zone',
            'rack' => 'Rack',
            'bin' => 'Bin',
            'shelf' => 'Shelf',
            'floor_area' => 'Floor Area',
            'cold_storage' => 'Cold Storage',
        )),
        array('name' => 'location_name', 'label' => 'Location Name', 'type' => 'text', 'required' => true, 'placeholder' => 'Example: Rack A1 / Bin A1-01'),
        array('name' => 'location_code', 'label' => 'Location Code', 'type' => 'text', 'placeholder' => 'Auto if blank'),
        array('name' => 'capacity_qty', 'label' => 'Capacity Qty', 'type' => 'number', 'min' => '0', 'step' => '0.0001'),
        array('name' => 'zone_name', 'label' => 'Zone Name', 'type' => 'text', 'placeholder' => 'Example: Raw Material Zone'),
        array('name' => 'rack_name', 'label' => 'Rack Name', 'type' => 'text', 'placeholder' => 'Example: Rack A1'),
        array('name' => 'bin_name', 'label' => 'Bin Name', 'type' => 'text', 'placeholder' => 'Example: Bin A1-01'),
        array('name' => 'status', 'label' => 'Status', 'type' => 'select', 'empty' => 'Select status', 'options' => array('active' => 'Active', 'inactive' => 'Inactive', 'blocked' => 'Blocked')),
    ),
);

include APPPATH . 'Views/Inventory/Pages/Masters/_master-page.php';
