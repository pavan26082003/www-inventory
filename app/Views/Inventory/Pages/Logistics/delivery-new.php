<?php
$ilgIcon = 'truck';
$ilgTitle = 'New Delivery';
$ilgText = 'A delivery record will be created here when dispatch posting is implemented. This page does not save a delivery.';
$ilgPageKey = 'logistics-delivery-new';
$ilgActionPage = 'logistics-deliveries';
$ilgActionLabel = 'Back to Deliveries';
$ilgMessage = 'Creating a delivery is not available yet. The shared Tracking module is unchanged, and no GPS session is started from Inventory.';
include __DIR__ . '/partials/pending.php';
