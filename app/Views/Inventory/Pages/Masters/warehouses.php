<?php
/**
 * Inventory Warehouses View
 * Place this file in: app/Views/Inventory/Pages/Masters/warehouses.php
 * PHP 7.4.33 compatible.
 */

$masterPageConfig = array(
    'page_key' => 'warehouses',
    'title' => 'Warehouses',
    'subtitle' => 'Maintain branch-linked stores, production stores, return bays and transit warehouses used by stock control.',
    'kicker' => 'Setup / Masters',
    'icon' => 'warehouse',
    'row_icon' => 'warehouse',
    'row_icon_color' => 'violet',
    'list_endpoint' => 'warehouses',
    'save_endpoint' => 'warehouses/save',
    'toggle_endpoint' => 'warehouses/toggle',
    'add_label' => 'Add Warehouse',
    'modal_add_title' => 'Add Warehouse',
    'modal_edit_title' => 'Edit Warehouse',
    'modal_note' => 'Warehouse code can be left blank for auto generation. Keep one default warehouse per branch and one active receiving-staging location per receiving warehouse.',
    'list_title' => 'Warehouse List',
    'list_note' => 'Warehouses are used by stock balances, transfers, opening stock, request reservations and issue posting.',
    'search_placeholder' => 'Search warehouse name, code, city, type or manager email',
    'search_fields' => array('warehouse_name', 'warehouse_code', 'warehouse_type', 'branch_name', 'manager_name', 'manager_email', 'city', 'state', 'email', 'phone'),
    'title_field' => 'warehouse_name',
    'subtitle_field' => 'warehouse_code',
    'badge_field' => 'status',
    'dropdowns' => true,
    'export_name' => 'inventory_warehouses.csv',
    'filters' => array(
        array(
            'key' => 'warehouse_type',
            'row_key' => 'warehouse_type',
            'empty' => 'All warehouse types',
            'options' => array(
                'main' => 'Main',
                'branch' => 'Branch',
                'production' => 'Production',
                'transit' => 'Transit',
                'returns' => 'Returns',
                'scrap' => 'Scrap',
                'third_party' => 'Third Party',
            ),
        ),
        array(
            'key' => 'status',
            'row_key' => 'status',
            'empty' => 'All status',
            'options' => array(
                'active' => 'Active',
                'inactive' => 'Inactive',
            ),
        ),
    ),
    'stats' => array(
        array('label' => 'Warehouses', 'type' => 'count'),
        array('label' => 'Active', 'type' => 'count_by', 'key' => 'status', 'value' => 'active'),
        array('label' => 'Locations', 'type' => 'sum', 'key' => 'location_count', 'format' => 'qty'),
        array('label' => 'Available Qty', 'type' => 'sum', 'key' => 'available_quantity', 'format' => 'qty'),
    ),
    'meta' => array(
        array('label' => 'Branch', 'key' => 'branch_name'),
        array('label' => 'Manager', 'key' => 'manager_name'),
        array('label' => 'Type', 'key' => 'warehouse_type'),
        array('label' => 'City', 'key' => 'city'),
        array('label' => 'Locations', 'key' => 'location_count', 'format' => 'qty'),
        array('label' => 'Available', 'key' => 'available_quantity', 'format' => 'qty'),
        array('label' => 'Inbound Route', 'key' => 'inbound_route_label'),
        array('label' => 'Default', 'key' => 'is_default', 'format' => 'yesno'),
    ),
    'default_values' => array(
        'status' => 'active',
        'country' => 'India',
    ),
    'fields' => array(
        array('name' => 'warehouse_name', 'label' => 'Warehouse Name', 'type' => 'text', 'required' => true, 'placeholder' => 'Example: Main Warehouse'),
        array('name' => 'warehouse_code', 'label' => 'Warehouse Code', 'type' => 'text', 'placeholder' => 'Auto if blank'),
        array('name' => 'warehouse_type', 'label' => 'Warehouse Type', 'type' => 'select', 'required' => true, 'empty' => 'Select type', 'options' => array(
            'main' => 'Main',
            'branch' => 'Branch',
            'production' => 'Production',
            'transit' => 'Transit',
            'returns' => 'Returns',
            'scrap' => 'Scrap',
            'third_party' => 'Third Party',
        )),
        array('name' => 'branch_id', 'label' => 'Branch', 'type' => 'select', 'required' => true, 'empty' => 'Select branch', 'source' => 'branches', 'value_key' => 'id', 'label_fields' => array('branch_code', 'branch_name', 'city')),
        array('name' => 'manager_user_id', 'label' => 'Warehouse Manager', 'type' => 'select', 'empty' => 'Select manager', 'source' => 'warehouse_managers', 'value_key' => 'id', 'label_fields' => array('display_name', 'email')),
        array('name' => 'email', 'label' => 'Warehouse Email', 'type' => 'email', 'placeholder' => 'warehouse@company.com'),
        array('name' => 'phone', 'label' => 'Phone', 'type' => 'text', 'placeholder' => '+91 90000 00000'),
        array('name' => 'city', 'label' => 'City', 'type' => 'text', 'placeholder' => 'Hyderabad'),
        array('name' => 'state', 'label' => 'State', 'type' => 'text', 'placeholder' => 'Telangana'),
        array('name' => 'country', 'label' => 'Country', 'type' => 'text', 'placeholder' => 'India'),
        array('name' => 'pincode', 'label' => 'Pincode', 'type' => 'text', 'placeholder' => '500001'),
        array('name' => 'is_default', 'label' => 'Default Warehouse', 'type' => 'checkbox'),
        array('name' => 'status', 'label' => 'Status', 'type' => 'select', 'empty' => 'Select status', 'options' => array('active' => 'Active', 'inactive' => 'Inactive')),
        array('name' => 'address_line1', 'label' => 'Address Line 1', 'type' => 'textarea', 'width' => 'full', 'placeholder' => 'Warehouse address'),
        array('name' => 'address_line2', 'label' => 'Address Line 2', 'type' => 'textarea', 'width' => 'full', 'placeholder' => 'Optional address continuation'),
    ),
);

include APPPATH . 'Views/Inventory/Pages/Masters/_master-page.php';
