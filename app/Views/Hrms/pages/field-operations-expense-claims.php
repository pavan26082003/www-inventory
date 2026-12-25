<?php
/** Field Operations — expense claims (manager review / employee My Claims). PHP 7.4 compatible. */
$claimsMode = strtolower(trim((string) ($expense_claims_mode ?? 'employee')));
$isManagerClaims = $claimsMode === 'manager';
$claimEndpoints = is_array($field_operations_endpoints ?? null) ? $field_operations_endpoints : array();
$claimAccess = is_array($field_operations_access ?? null) ? $field_operations_access : array();
$claimConfig = array(
    'mode' => $isManagerClaims ? 'manager' : 'employee',
    'endpoints' => $claimEndpoints,
    'access' => $claimAccess,
    'csrf' => array(
        'tokenName' => function_exists('csrf_token') ? csrf_token() : '',
        'hash' => function_exists('csrf_hash') ? csrf_hash() : '',
        'headerName' => function_exists('csrf_header') ? csrf_header() : 'X-CSRF-TOKEN',
        'cookieName' => function_exists('csrf_cookie') ? csrf_cookie() : 'rise_csrf_cookie',
    ),
    'today' => date('Y-m-d'),
);

// Logs & Monitoring erp-* shell. Included by travel-claims / my-claims wrappers.
if ($isManagerClaims) {
    require __DIR__ . '/field-operations-expense-claims-manager-register.php';
    return;
}

require __DIR__ . '/field-operations-expense-claims-employee-register.php';
