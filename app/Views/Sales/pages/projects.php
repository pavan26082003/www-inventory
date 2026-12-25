<?php
$crm = array(
    'key' => 'projects',
    'title' => 'Projects',
    'subtitle' => 'Delivery work linked to won deals and sales orders.',
    'icon' => 'folder-kanban',
    'create' => 'Project',
    'kanban' => true,
    'kanban_stages' => array('Kickoff', 'In progress', 'Done'),
    'tabs' => array('all' => 'All projects', 'progress' => 'In progress', 'done' => 'Done'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Project', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Progress'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Linked to'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::projects(),
);
require __DIR__ . '/_crm-module.php';
