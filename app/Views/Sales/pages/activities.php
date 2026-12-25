<?php
$crm = array(
    'key' => 'activities',
    'title' => 'Activities',
    'subtitle' => 'Calls, meetings, tasks and emails in one activity stream.',
    'icon' => 'calendar-check',
    'create' => 'Activity',
    'kanban' => true,
    'kanban_stages' => array('Open', 'Overdue', 'Completed'),
    'tabs' => array('all' => 'All', 'open' => 'Open', 'overdue' => 'Overdue', 'completed' => 'Done'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Activity', 'type' => 'person'),
        array('key' => 'type', 'label' => 'Type', 'type' => 'chip'),
        array('key' => 'due', 'label' => 'When'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Related'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::activities(),
);
require __DIR__ . '/_crm-module.php';
