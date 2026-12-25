<?php
$crm = array(
    'key' => 'products',
    'title' => 'Products',
    'subtitle' => 'Catalog used on quotes, orders and invoices.',
    'icon' => 'package',
    'create' => 'Product',
    'tabs' => array('all' => 'All products', 'saas' => 'SaaS', 'add-on' => 'Add-ons', 'service' => 'Services'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Product', 'type' => 'person'),
        array('key' => 'type', 'label' => 'Type', 'type' => 'chip'),
        array('key' => 'company', 'label' => 'Family'),
        array('key' => 'amount', 'label' => 'Price'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::products(),
);
require __DIR__ . '/_crm-module.php';
