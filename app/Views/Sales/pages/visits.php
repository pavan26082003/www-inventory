<?php
$crm = array(
    'key' => 'visits',
    'title' => 'Visits',
    'subtitle' => 'Website sessions matched to leads and accounts.',
    'icon' => 'globe',
    'create' => 'Visit rule',
    'tabs' => array('all' => 'All visits', 'hot' => 'Hot', 'warm' => 'Warm', 'new' => 'New'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Page', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Depth'),
        array('key' => 'stage', 'label' => 'Intent', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Source', 'type' => 'chip'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::visits(),
);
require __DIR__ . '/_crm-module.php';
