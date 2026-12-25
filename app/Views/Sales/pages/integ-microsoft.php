<?php
$integ = array(
    'key' => 'integ-microsoft',
    'title' => 'Microsoft',
    'kicker' => 'Integrations',
    'blurb' => 'Outlook, Teams and OneDrive sit next to the same CRM records.',
    'cards' => array(
        array('title' => 'Outlook', 'body' => 'Capture emails against accounts and contacts.', 'icon' => 'mail', 'tone' => 'is-pink'),
        array('title' => 'Teams', 'body' => 'Start a deal huddle without leaving the record.', 'icon' => 'users', 'tone' => 'is-gold'),
        array('title' => 'OneDrive', 'body' => 'File quotes and contracts on the Documents module.', 'icon' => 'cloud', 'tone' => 'is-green'),
    ),
);
require __DIR__ . '/_integ-landing.php';
