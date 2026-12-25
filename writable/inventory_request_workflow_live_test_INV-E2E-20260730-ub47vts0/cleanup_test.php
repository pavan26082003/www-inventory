<?php
/**
 * Cleanup for INV-E2E-20260730-ub47vts0
 *
 * Accepts only the exact generated test run ID.
 * No-op because the live test aborted before creating records.
 *
 * Usage:
 *   php cleanup_test.php INV-E2E-20260730-ub47vts0
 */
$expected = 'INV-E2E-20260730-ub47vts0';
$runId = isset($argv[1]) ? (string) $argv[1] : '';
if ($runId !== $expected) {
    fwrite(STDERR, "Refusing cleanup: run ID mismatch. Expected {$expected}\n");
    exit(1);
}
echo "No cleanup required for {$runId} (abort before create).\n";
exit(0);
