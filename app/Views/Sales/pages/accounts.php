<?php
$crm = array(
    'key' => 'accounts',
    'title' => 'Accounts',
    'subtitle' => 'Customer and prospect companies with industry, coverage and lifetime value.',
    'icon' => 'building-2',
    'create' => 'Account',
    'tabs' => array('all' => 'All accounts', 'customer' => 'Customers', 'prospect' => 'Prospects', 'enterprise' => 'Enterprise'),
    'kpis' => array(
        array('label' => 'Accounts', 'value' => '128', 'delta' => '+6', 'up' => true, 'icon' => 'building-2'),
        array('label' => 'Customers', 'value' => '74', 'delta' => '+3', 'up' => true, 'icon' => 'badge-check'),
        array('label' => 'Expansion pipeline', 'value' => '₹5.1 Cr', 'delta' => '+11%', 'up' => true, 'icon' => 'trending-up'),
        array('label' => 'Health at risk', 'value' => '4', 'delta' => '-1', 'up' => true, 'icon' => 'heart-pulse'),
    ),
    'columns' => array(
        array('key' => 'name', 'label' => 'Account', 'type' => 'person'),
        array('key' => 'industry', 'label' => 'Industry', 'type' => 'chip'),
        array('key' => 'type', 'label' => 'Segment'),
        array('key' => 'city', 'label' => 'HQ'),
        array('key' => 'employees', 'label' => 'People'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'amount', 'label' => 'LTV'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::accounts(),
);
require __DIR__ . '/_crm-module.php';
