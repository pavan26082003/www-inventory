<?php
$crm = array(
    'key' => 'price-books',
    'title' => 'Price Books',
    'subtitle' => 'List, volume and partner pricing used on quotes.',
    'icon' => 'book-open',
    'create' => 'Price book',
    'tabs' => array('all' => 'All books', 'active' => 'Active'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Price book', 'type' => 'person'),
        array('key' => 'type', 'label' => 'Type', 'type' => 'chip'),
        array('key' => 'company', 'label' => 'Currency'),
        array('key' => 'amount', 'label' => 'SKUs'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::priceBooks(),
);
require __DIR__ . '/_crm-module.php';
