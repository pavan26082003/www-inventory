<?php
$crm = array(
    'key' => 'vendors',
    'title' => 'Vendors',
    'subtitle' => 'Suppliers and implementation partners.',
    'icon' => 'store',
    'create' => 'Vendor',
    'tabs' => array('all' => 'All vendors', 'preferred' => 'Preferred', 'active' => 'Active'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Vendor', 'type' => 'person'),
        array('key' => 'company', 'label' => 'Category', 'type' => 'chip'),
        array('key' => 'email', 'label' => 'Email'),
        array('key' => 'phone', 'label' => 'Phone'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'amount', 'label' => 'YTD spend'),
        array('key' => 'city', 'label' => 'City'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::vendors(),
);
require __DIR__ . '/_crm-module.php';
