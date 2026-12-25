<?php
$crm = array(
    'key' => 'follow-ups',
    'title' => 'Follow-ups',
    'subtitle' => 'Reminders that keep every deal moving — overdue, today, upcoming.',
    'icon' => 'bell-ring',
    'create' => 'Follow-up',
    'kanban' => true,
    'kanban_stages' => array('Overdue', 'Due today', 'Upcoming', 'Done'),
    'tabs' => array('all' => 'All', 'overdue' => 'Overdue', 'today' => 'Today', 'done' => 'Done'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Follow-up', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Related value'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Linked to', 'type' => 'chip'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::followUps(),
);
require __DIR__ . '/_crm-module.php';
