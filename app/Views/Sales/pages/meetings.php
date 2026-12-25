<?php
$crm = array(
    'key' => 'meetings',
    'title' => 'Meetings',
    'subtitle' => 'Demos, QBR and discovery on the calendar.',
    'icon' => 'calendar',
    'create' => 'Meeting',
    'tabs' => array('all' => 'All meetings', 'open' => 'Upcoming', 'completed' => 'Completed'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Meeting', 'type' => 'person'),
        array('key' => 'due', 'label' => 'When'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Related'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::meetings(),
);
require __DIR__ . '/_crm-module.php';
