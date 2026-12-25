<?php
$crm = array(
    'key' => 'solutions',
    'title' => 'Solutions',
    'subtitle' => 'Knowledge base articles used by support and sales.',
    'icon' => 'book-marked',
    'create' => 'Solution',
    'tabs' => array('all' => 'All', 'published' => 'Published', 'draft' => 'Draft'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Solution', 'type' => 'person'),
        array('key' => 'source', 'label' => 'Topic', 'type' => 'chip'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::solutions(),
);
require __DIR__ . '/_crm-module.php';
