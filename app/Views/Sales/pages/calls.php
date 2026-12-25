<?php
$crm = array(
    'key' => 'calls',
    'title' => 'Calls',
    'subtitle' => 'Logged and scheduled calls across the pipeline.',
    'icon' => 'phone',
    'create' => 'Call',
    'tabs' => array('all' => 'All calls', 'open' => 'Scheduled', 'completed' => 'Completed'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Call', 'type' => 'person'),
        array('key' => 'phone', 'label' => 'Number'),
        array('key' => 'due', 'label' => 'When'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::calls(),
);
require __DIR__ . '/_crm-module.php';
