<?php
$crm = array(
    'key' => 'documents',
    'title' => 'Documents',
    'subtitle' => 'Files attached to leads, deals and accounts.',
    'icon' => 'file',
    'create' => 'Document',
    'tabs' => array('all' => 'All files', 'shared' => 'Shared', 'signed' => 'Signed', 'internal' => 'Internal'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Document', 'type' => 'person'),
        array('key' => 'source', 'label' => 'Related to', 'type' => 'chip'),
        array('key' => 'amount', 'label' => 'Size'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::documents(),
);
require __DIR__ . '/_crm-module.php';
