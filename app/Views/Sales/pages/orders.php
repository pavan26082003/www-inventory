<?php
$crm = array(
    'key' => 'orders',
    'title' => 'Sales orders',
    'subtitle' => 'Confirmed commercial documents ready for fulfilment and invoicing.',
    'icon' => 'shopping-bag',
    'create' => 'Sales order',
    'kanban' => true,
    'kanban_stages' => array('Draft', 'Confirmed', 'Partial', 'Fulfilled'),
    'tabs' => array('all' => 'All orders', 'confirmed' => 'Confirmed', 'fulfilled' => 'Fulfilled', 'draft' => 'Draft'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Order', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Amount'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Source'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::orders(),
);
require __DIR__ . '/_crm-module.php';
