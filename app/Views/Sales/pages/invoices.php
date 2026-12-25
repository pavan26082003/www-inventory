<?php
$crm = array(
    'key' => 'invoices',
    'title' => 'Invoices',
    'subtitle' => 'Billing from won deals — draft, sent, paid and overdue.',
    'icon' => 'receipt',
    'create' => 'Invoice',
    'kanban' => true,
    'kanban_stages' => array('Draft', 'Sent', 'Paid', 'Overdue'),
    'tabs' => array('all' => 'All invoices', 'sent' => 'Sent', 'paid' => 'Paid', 'overdue' => 'Overdue'),
    'kpis' => array(
        array('label' => 'Outstanding', 'value' => '₹86 L', 'delta' => '-₹12 L', 'up' => true, 'icon' => 'wallet'),
        array('label' => 'Collected MTD', 'value' => '₹2.1 Cr', 'delta' => '+9%', 'up' => true, 'icon' => 'banknote'),
        array('label' => 'Overdue', 'value' => '₹16 L', 'delta' => '+1', 'up' => false, 'icon' => 'alert-circle'),
        array('label' => 'DSO', 'value' => '29 days', 'delta' => '-2 days', 'up' => true, 'icon' => 'timer'),
    ),
    'columns' => array(
        array('key' => 'name', 'label' => 'Invoice', 'type' => 'person'),
        array('key' => 'amount', 'label' => 'Amount'),
        array('key' => 'stage', 'label' => 'Status', 'type' => 'status'),
        array('key' => 'owner', 'label' => 'Owner', 'type' => 'owner'),
        array('key' => 'source', 'label' => 'Source'),
        array('key' => 'city', 'label' => 'Region'),
    ),
    'rows' => \App\Models\Sales\SalesDemoCatalog::invoices(),
);
require __DIR__ . '/_crm-module.php';
