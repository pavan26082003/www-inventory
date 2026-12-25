<?php
$crm = array(
    'key' => 'social',
    'title' => 'Social',
    'subtitle' => 'Mentions and lead ads from LinkedIn, X and Facebook.',
    'icon' => 'share-2',
    'create' => 'Social post',
    'tabs' => array('all' => 'All', 'new' => 'New', 'lead' => 'Leads', 'engaged' => 'Engaged'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Activity', 'type' => 'person'),
        array('key' => 'source', 'label' => 'Network', 'type' => 'chip'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::social(),
);
require __DIR__ . '/_crm-module.php';
