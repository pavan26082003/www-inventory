<?php
$crm = array(
    'key' => 'leads',
    'title' => 'Leads',
    'subtitle' => 'Capture, score and convert inbound demand — Zoho Lead view, Google-clean.',
    'icon' => 'user-plus',
    'create' => 'Lead',
    'kanban' => true,
    'kanban_stages' => array('New', 'Contacted', 'Qualified', 'Proposal', 'Converted'),
    'tabs' => array('all' => 'All leads', 'mine' => 'My leads', 'new' => 'New', 'hot' => 'Hot', 'converted' => 'Converted'),
    'kpis' => array(
        array('label' => 'Open leads', 'value' => '248', 'delta' => '+18%', 'up' => true, 'icon' => 'user-plus'),
        array('label' => 'MQL this week', 'value' => '36', 'delta' => '+9', 'up' => true, 'icon' => 'sparkles'),
        array('label' => 'Avg. score', 'value' => '76', 'delta' => '+4', 'up' => true, 'icon' => 'gauge'),
        array('label' => 'Convert rate', 'value' => '19%', 'delta' => '+2.1 pts', 'up' => true, 'icon' => 'target'),
    ),
    'columns' => array(
        array('key' => 'name', 'label' => 'Lead', 'type' => 'person'),
        array('key' => 'email', 'label' => 'Email'),
        array('key' => 'phone', 'label' => 'Phone'),
        array('key' => 'source', 'label' => 'Source', 'type' => 'chip'),
        array('key' => 'stage', 'label' => 'Stage', 'type' => 'status'),
        array('key' => 'temp', 'label' => 'Temp', 'type' => 'status'),
        array('key' => 'score', 'label' => 'Score', 'type' => 'score'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'amount', 'label' => 'Est. value'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::leads(),
);
require __DIR__ . '/_crm-module.php';
