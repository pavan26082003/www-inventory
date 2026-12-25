<?php
$ilgPanel = '';
try {
    $ilgPanel = (string) (service('request')->getGet('panel') ?: '');
} catch (\Throwable $e) {
    $ilgPanel = '';
}
if ((string) ($active_page ?? '') === 'live-tracking') {
    $ilgPanel = 'tracking';
}
if ($ilgPanel !== 'tracking') {
    $ilgPanel = 'register';
}
$ilgIcon = 'truck';
$ilgTitle = 'Deliveries';
$ilgText = 'Delivery Register and Live Tracking belong to the same transportation workflow. Neither register is implemented yet.';
$ilgPageKey = 'logistics-deliveries';
$ilgFilters = array('register' => 'Delivery Register', 'tracking' => 'Live Tracking');
$ilgActive = $ilgPanel;
$ilgActionPage = 'logistics-delivery-new';
$ilgActionLabel = 'New Delivery';
$ilgMessage = $ilgPanel === 'tracking'
    ? 'Live tracking is not connected. GPS stays on the shared Tracking module. Inventory does not start a tracking session from this page.'
    : 'The delivery register is not available yet. No delivery rows are shown because none can be loaded.';
include __DIR__ . '/partials/pending.php';
