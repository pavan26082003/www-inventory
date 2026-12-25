<?php
$crm = array(
    'key' => 'tasks',
    'title' => 'Tasks',
    'subtitle' => 'Work items that keep deals and accounts moving.',
    'icon' => 'check-square',
    'create' => 'Task',
    'kanban' => true,
    'kanban_stages' => array('Open', 'Overdue', 'Completed'),
    'tabs' => array('all' => 'All tasks', 'open' => 'Open', 'overdue' => 'Overdue', 'completed' => 'Completed'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Task', 'type' => 'person'),
        array('key' => 'due', 'label' => 'Due'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Related'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::tasks(),
);
require __DIR__ . '/_crm-module.php';
