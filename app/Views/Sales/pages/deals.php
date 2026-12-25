<?php
$crm = array(
    'key' => 'deals',
    'title' => 'Deals',
    'subtitle' => 'Opportunity pipeline with stages, probability and close dates — Zoho Deals board.',
    'icon' => 'handshake',
    'create' => 'Deal',
    'default_view' => 'kanban',
    'kanban' => true,
    'kanban_stages' => array('Qualification', 'Needs Analysis', 'Proposal', 'Negotiation', 'Closed Won', 'Closed Lost'),
    'tabs' => array('all' => 'All deals', 'mine' => 'My deals', 'open' => 'Open', 'won' => 'Won', 'lost' => 'Lost'),
    'kpis' => array(
        array('label' => 'Open pipeline', 'value' => '₹18.4 Cr', 'delta' => '+12.6%', 'up' => true, 'icon' => 'line-chart'),
        array('label' => 'Weighted', 'value' => '₹7.9 Cr', 'delta' => '+5%', 'up' => true, 'icon' => 'scale'),
        array('label' => 'Closing this month', 'value' => '11', 'delta' => '+2', 'up' => true, 'icon' => 'calendar'),
        array('label' => 'Win rate', 'value' => '31.4%', 'delta' => '+2.2 pts', 'up' => true, 'icon' => 'trophy'),
    ),
    'columns' => array(
        array('key' => 'name', 'label' => 'Deal', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Amount'),
        array('key' => 'stage', 'label' => 'Stage', 'type' => 'status'),
        array('key' => 'prob', 'label' => 'Prob. %', 'type' => 'score'),
        array('key' => 'close', 'label' => 'Close date'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Source', 'type' => 'chip'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::deals(),
);
require __DIR__ . '/_crm-module.php';
