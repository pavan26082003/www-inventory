<?php
$crm = array(
    'key' => 'campaigns',
    'title' => 'Campaigns',
    'subtitle' => 'Outbound, webinars, ABM and events feeding the CRM pipeline.',
    'icon' => 'megaphone',
    'create' => 'Campaign',
    'kanban' => true,
    'kanban_stages' => array('Scheduled', 'Active', 'Completed'),
    'tabs' => array('all' => 'All', 'active' => 'Active', 'scheduled' => 'Scheduled', 'completed' => 'Completed'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Campaign', 'type' => 'person'),
        array('key' => 'type', 'label' => 'Type', 'type' => 'chip'),
        array('key' => 'source', 'label' => 'Channel'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'amount', 'label' => 'Spend'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::campaigns(),
);
require __DIR__ . '/_crm-module.php';
