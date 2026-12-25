<?php
$crm = array(
    'key' => 'salesinbox',
    'title' => 'SalesInbox',
    'subtitle' => 'Email synced to CRM records — same idea as Zoho SalesInbox.',
    'icon' => 'mail',
    'create' => 'Email',
    'tabs' => array('all' => 'All mail', 'unread' => 'Unread', 'open' => 'Open', 'done' => 'Done'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Subject', 'type' => 'person'),
        array('key' => 'email', 'label' => 'From'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::salesInbox(),
);
require __DIR__ . '/_crm-module.php';
