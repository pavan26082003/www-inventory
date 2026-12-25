<?php
require_once __DIR__ . '/_bootstrap.php';
erp_bridge_require_method('GET');

$db = erp_bridge_db();
$tables = array(
    'erp_requests',
    'erp_request_items',
    'erp_module_integration_requests',
    'erp_request_module_links',
    'erp_request_documents',
    'erp_request_attachments',
    'erp_request_events',
    'erp_notifications'
);
$status = array();
foreach ($tables as $table) {
    $status[$table] = erp_bridge_table_exists($table) ? 'ok' : 'missing';
}

erp_bridge_json_response(true, 'ERP Bridge API is reachable.', array(
    'database' => 'erp_db',
    'tables' => $status,
    'time' => date('Y-m-d H:i:s'),
    'api_path' => 'APIs/V1/erp',
));
