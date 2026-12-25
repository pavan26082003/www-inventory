<?php
$integ = array(
    'key' => 'integ-zoho',
    'title' => 'Zoho',
    'kicker' => 'Integrations',
    'blurb' => 'Connect Zoho apps to this CRM so leads, invoices and projects stay in one timeline.',
    'cards' => array(
        array('title' => 'Books', 'body' => 'Push won deals to invoices without leaving the pipeline.', 'icon' => 'book', 'tone' => 'is-gold'),
        array('title' => 'Campaigns', 'body' => 'Sync marketing lists and campaign members into Leads.', 'icon' => 'megaphone', 'tone' => 'is-pink'),
        array('title' => 'Projects', 'body' => 'Open a delivery project the moment a deal is marked won.', 'icon' => 'folder-kanban', 'tone' => 'is-green'),
    ),
);
require __DIR__ . '/_integ-landing.php';
