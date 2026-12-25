<?php

/**
 * Persist canonical v2 Exit statuses for rows still carrying legacy labels.
 * Usage: php writable/scripts/normalize_exit_legacy_statuses.php [--brand=1] [--dry-run]
 */

require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;

require_once dirname(dirname(__DIR__)) . '/app/Services/HRMS/Exit/ExitStatusCompatibility.php';

use App\Services\HRMS\Exit\ExitStatusCompatibility;

$brandId = 0;
$dryRun = in_array('--dry-run', $argv, true);
foreach ($argv as $arg) {
    if (strpos($arg, '--brand=') === 0) {
        $brandId = (int) substr($arg, 8);
    }
}

$db = HRMS_Database::connect();
$sql = 'SELECT id, brand_id, case_number, status, current_stage, version_no FROM hrms_exit_records';
if ($brandId > 0) {
    $sql .= ' WHERE brand_id = ' . (int) $brandId;
}
$sql .= ' ORDER BY brand_id ASC, id ASC';

$result = $db->query($sql);
if (!$result) {
    fwrite(STDERR, "Query failed: " . $db->error . "\n");
    exit(1);
}

$updated = 0;
$skipped = 0;
echo ($dryRun ? "[DRY-RUN] " : '') . "Scanning exit records...\n";

while ($row = $result->fetch_assoc()) {
    $normalized = ExitStatusCompatibility::normalizeRecord($row);
    if (empty($normalized['changed'])) {
        $skipped++;
        continue;
    }
    echo sprintf(
        "  #%d %s brand=%d %s/%s -> %s/%s\n",
        (int) $row['id'],
        (string) $row['case_number'],
        (int) $row['brand_id'],
        (string) $row['status'],
        (string) $row['current_stage'],
        $normalized['status'],
        $normalized['current_stage']
    );
    if (!$dryRun) {
        $stmt = $db->prepare(
            'UPDATE hrms_exit_records SET status = ?, current_stage = ?, version_no = ?, updated_at = NOW() WHERE brand_id = ? AND id = ?'
        );
        $version = ((int) ($row['version_no'] ?? 1)) + 1;
        $status = $normalized['status'];
        $stage = $normalized['current_stage'];
        $bid = (int) $row['brand_id'];
        $id = (int) $row['id'];
        $stmt->bind_param('ssiii', $status, $stage, $version, $bid, $id);
        if (!$stmt->execute()) {
            fwrite(STDERR, "Update failed for #{$id}: " . $stmt->error . "\n");
            exit(1);
        }
        $stmt->close();
    }
    $updated++;
}

echo "Updated={$updated} Unchanged={$skipped}\n";
