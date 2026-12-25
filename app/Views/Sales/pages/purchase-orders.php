<?php
$crm = array(
    'key' => 'purchase-orders',
    'title' => 'Purchase Orders',
    'subtitle' => 'Vendor POs raised from fulfilment and implementation.',
    'icon' => 'clipboard-list',
    'create' => 'Purchase order',
    'kanban' => true,
    'kanban_stages' => array('Draft', 'Issued', 'Received'),
    'tabs' => array('all' => 'All POs', 'draft' => 'Draft', 'issued' => 'Issued', 'received' => 'Received'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Purchase order', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Amount'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Source'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::purchaseOrders(),
);
require __DIR__ . '/_crm-module.php';
