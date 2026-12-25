<?php
$crm = array(
    'key' => 'contacts',
    'title' => 'Contacts',
    'subtitle' => 'People behind every account — roles, reachability, and ownership.',
    'icon' => 'contact',
    'create' => 'Contact',
    'tabs' => array('all' => 'All contacts', 'mine' => 'My contacts', 'active' => 'Active', 'inactive' => 'Inactive'),
    'columns' => array(
        array('key' => 'name', 'label' => 'Contact', 'type' => 'person'),
        array('key' => 'email', 'label' => 'Email'),
        array('key' => 'phone', 'label' => 'Phone'),
        array('key' => 'source', 'label' => 'Role', 'type' => 'chip'),
        array('key' => 'subtitle', 'label' => 'Title'),
        array('key' => 'city', 'label' => 'City'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::contacts(),
);
require __DIR__ . '/_crm-module.php';
