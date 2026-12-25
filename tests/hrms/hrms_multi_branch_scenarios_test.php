<?php
/**
 * Legacy multi-branch scenarios wrapper.
 * Credentials must come from environment. This script no longer mutates live
 * ERP grants or employee assignments — use hrms_multi_branch_stabilization_test.php.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$email = getenv('HRMS_ADMIN_EMAIL') ?: '';
$password = getenv('HRMS_ADMIN_PASSWORD') ?: '';
if ($email === '' || $password === '') {
    fwrite(STDERR, "NOT TESTED: set HRMS_ADMIN_EMAIL and HRMS_ADMIN_PASSWORD\n");
    fwrite(STDERR, "Prefer tests/hrms/hrms_multi_branch_stabilization_test.php for fixture-isolated coverage.\n");
    exit(0);
}

// Delegate to stabilization suite (no live grant/assignment side effects).
passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/hrms_multi_branch_stabilization_test.php'), $code);
exit((int) $code);
