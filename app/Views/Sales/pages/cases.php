<?php
$crm = array(
    'key' => 'cases',
    'title' => 'Cases',
    'subtitle' => 'Support tickets linked to accounts and products.',
    'icon' => 'life-buoy',
    'create' => 'Case',
    'kanban' => true,
    'kanban_stages' => array('Open', 'Waiting', 'Resolved'),
    'tabs' => array('all' => 'All cases', 'open' => 'Open', 'waiting' => 'Waiting', 'resolved' => 'Resolved'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Case', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Priority', 'type' => 'chip'),
        array('key' => 'source', 'label' => 'Channel'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::cases(),
);
require __DIR__ . '/_crm-module.php';
