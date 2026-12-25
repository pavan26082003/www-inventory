<?php
$integ = array(
    'key' => 'integ-extension',
    'title' => 'Extension Builder',
    'kicker' => 'Integrations',
    'blurb' => 'Build private widgets, related lists and buttons for this CRM workspace.',
    'cards' => array(
        array('title' => 'Widgets', 'body' => 'Embed custom panels on lead and deal detail.', 'icon' => 'layout-dashboard', 'tone' => 'is-pink'),
        array('title' => 'Functions', 'body' => 'Run server-side logic on stage changes.', 'icon' => 'code', 'tone' => 'is-gold'),
        array('title' => 'Publish', 'body' => 'Ship internally or list in Marketplace.', 'icon' => 'rocket', 'tone' => 'is-green'),
    ),
);
require __DIR__ . '/_integ-landing.php';
