<?php
/**
 * Legacy AMS API entry ? deprecated.
 * Use CodeIgniter route: /api/v1/asset-management/...
 * Controllers now live in App\Controllers\AssetManagement.
 */
header('Content-Type: application/json; charset=utf-8');
http_response_code(410);
echo json_encode(array(
  'success' => false,
  'message' => 'Legacy AMS API entry removed. Use /api/v1/asset-management (App Controllers).',
  'data' => new stdClass(),
  'errors' => array('legacy_entry' => true),
  'meta' => array()
));
