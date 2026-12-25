<?php
$crm = array(
    'key' => 'quotes',
    'title' => 'Quotes',
    'subtitle' => 'Proposals with revisions, validity and conversion to sales orders.',
    'icon' => 'file-text',
    'create' => 'Quote',
    'kanban' => true,
    'kanban_stages' => array('Draft', 'Sent', 'Accepted', 'Converted'),
    'tabs' => array('all' => 'All quotes', 'draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Quote', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Amount'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Related deal'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::quotes(),
);
require __DIR__ . '/_crm-module.php';
