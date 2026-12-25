<?php
$integ = array(
    'key' => 'integ-google',
    'title' => 'Google',
    'kicker' => 'Integrations',
    'blurb' => 'Bring Gmail, Calendar and Meet into CRM activities without extra tabs.',
    'cards' => array(
        array('title' => 'Gmail', 'body' => 'Log threads to leads and deals from SalesInbox.', 'icon' => 'mail', 'tone' => 'is-pink'),
        array('title' => 'Calendar', 'body' => 'Meetings created here appear on Google Calendar.', 'icon' => 'calendar', 'tone' => 'is-gold'),
        array('title' => 'Contacts', 'body' => 'Keep people in sync both ways, with owner preserved.', 'icon' => 'contact', 'tone' => 'is-green'),
    ),
);
require __DIR__ . '/_integ-landing.php';
