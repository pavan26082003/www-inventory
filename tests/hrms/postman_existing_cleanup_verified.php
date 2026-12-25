<?php
/**
 * Verify POSTMAN_HRMS_EXISTING_ manifest rows, then delete ONLY verified exact PKs.
 * Never deletes hrms_users. No LIKE/broad DELETE nets.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;

$PREFIX = 'POSTMAN_HRMS_EXISTING_';
$DEVICE = 'POSTMAN-MOCK-DEVICE-01';
$TEST_DATE = '2026-08-25';
$BRAND_ID = 1;
$USER_IDS = array(3, 4, 5, 7);
$EXPECTED_USERS = array(
    3 => array('factor_user_id' => 1002, 'employee_code' => 'EMP002'),
    4 => array('factor_user_id' => 9103, 'employee_code' => 'EMP003'),
    5 => array('factor_user_id' => 74, 'employee_code' => 'EMP004'),
    7 => array('factor_user_id' => 9104, 'employee_code' => 'EMP006'),
);

$manifestPath = $root . '/writable/logs/postman_hrms_existing_manifest.json';
if (!is_file($manifestPath)) {
    fwrite(STDERR, "Manifest missing: {$manifestPath}\n");
    exit(1);
}
$manifest = json_decode((string) file_get_contents($manifestPath), true);
if (!is_array($manifest) || empty($manifest['created'])) {
    fwrite(STDERR, "Invalid manifest\n");
    exit(1);
}

$db = HRMS_Database::connect();
$created = $manifest['created'];
$errors = array();
$verified = array(
    'hrms_attendance_punches' => array(),
    'hrms_daily_attendance' => array(),
    'hrms_monthly_attendance_summaries' => array(),
    'hrms_external_attendance_imports' => array(),
    'hrms_external_attendance_sync_runs' => array(),
    'hrms_external_device_mappings' => array(),
);

// Snapshot employees before cleanup
$employeesBefore = array();
foreach ($USER_IDS as $uid) {
    $row = $db->query(
        'SELECT id, factor_user_id, employee_code, display_name, brand_id, branch_id, status FROM hrms_users WHERE id=' . (int) $uid
    )->fetch_assoc();
    if (!$row) {
        $errors[] = "Employee id={$uid} missing before cleanup";
        continue;
    }
    $exp = $EXPECTED_USERS[$uid];
    if ((int) $row['factor_user_id'] !== (int) $exp['factor_user_id']
        || (string) $row['employee_code'] !== (string) $exp['employee_code']
    ) {
        $errors[] = "Employee id={$uid} identity mismatch before cleanup";
    }
    $employeesBefore[$uid] = $row;
}

// --- Verify punches ---
foreach ((array) ($created['hrms_attendance_punches'] ?? array()) as $id) {
    $id = (int) $id;
    $row = $db->query('SELECT * FROM hrms_attendance_punches WHERE id=' . $id)->fetch_assoc();
    if (!$row) {
        $errors[] = "punch id={$id} not found";
        continue;
    }
    $ext = (string) ($row['external_punch_id'] ?? '');
    $ok = ((int) $row['brand_id'] === $BRAND_ID)
        && in_array((int) $row['user_id'], $USER_IDS, true)
        && (strpos($ext, 'attendance_device_db_' . $PREFIX) === 0
            || (string) ($row['device_identifier'] ?? '') === $DEVICE);
    if (!$ok) {
        $errors[] = "punch id={$id} failed ownership check: " . json_encode(array(
            'user_id' => $row['user_id'],
            'external_punch_id' => $ext,
            'device_identifier' => $row['device_identifier'] ?? null,
        ));
        continue;
    }
    $verified['hrms_attendance_punches'][] = $id;
}

// --- Verify daily ---
foreach ((array) ($created['hrms_daily_attendance'] ?? array()) as $id) {
    $id = (int) $id;
    $row = $db->query('SELECT * FROM hrms_daily_attendance WHERE id=' . $id)->fetch_assoc();
    if (!$row) {
        $errors[] = "daily id={$id} not found";
        continue;
    }
    $ok = ((int) $row['brand_id'] === $BRAND_ID)
        && in_array((int) $row['user_id'], $USER_IDS, true)
        && (string) $row['attendance_date'] === $TEST_DATE
        && (string) ($row['source'] ?? '') === 'device';
    if (!$ok) {
        $errors[] = "daily id={$id} failed ownership check";
        continue;
    }
    $verified['hrms_daily_attendance'][] = $id;
}

// --- Verify imports ---
foreach ((array) ($created['hrms_external_attendance_imports'] ?? array()) as $id) {
    $id = (int) $id;
    $row = $db->query('SELECT * FROM hrms_external_attendance_imports WHERE id=' . $id)->fetch_assoc();
    if (!$row) {
        $errors[] = "import id={$id} not found";
        continue;
    }
    $ext = (string) ($row['external_record_id'] ?? '');
    $ok = ((int) $row['brand_id'] === $BRAND_ID)
        && strpos($ext, $PREFIX) === 0;
    if (!$ok) {
        $errors[] = "import id={$id} failed ownership check ext={$ext}";
        continue;
    }
    $verified['hrms_external_attendance_imports'][] = $id;
}

// --- Verify monthly (created solely by this test) ---
foreach ((array) ($created['hrms_monthly_attendance_summaries'] ?? array()) as $id) {
    $id = (int) $id;
    $row = $db->query('SELECT * FROM hrms_monthly_attendance_summaries WHERE id=' . $id)->fetch_assoc();
    if (!$row) {
        $errors[] = "monthly id={$id} not found";
        continue;
    }
    $ok = ((int) $row['brand_id'] === $BRAND_ID)
        && in_array((int) $row['user_id'], $USER_IDS, true)
        && (string) $row['attendance_month'] === '2026-08-01'
        && substr((string) ($row['created_at'] ?? ''), 0, 10) === '2026-08-25';
    if (!$ok) {
        $errors[] = "monthly id={$id} failed ownership check";
        continue;
    }
    $verified['hrms_monthly_attendance_summaries'][] = $id;
}

// --- Verify device mapping ---
foreach ((array) ($created['hrms_external_device_mappings'] ?? array()) as $id) {
    $id = (int) $id;
    $row = $db->query('SELECT * FROM hrms_external_device_mappings WHERE id=' . $id)->fetch_assoc();
    if (!$row) {
        $errors[] = "device mapping id={$id} not found";
        continue;
    }
    $ok = ((int) $row['brand_id'] === $BRAND_ID)
        && (string) ($row['external_device_id'] ?? '') === $DEVICE;
    if (!$ok) {
        $errors[] = "device mapping id={$id} failed ownership check";
        continue;
    }
    $verified['hrms_external_device_mappings'][] = $id;
}

// --- Verify sync run ---
foreach ((array) ($created['hrms_external_attendance_sync_runs'] ?? array()) as $id) {
    $id = (int) $id;
    $row = $db->query('SELECT * FROM hrms_external_attendance_sync_runs WHERE id=' . $id)->fetch_assoc();
    if (!$row) {
        $errors[] = "sync_run id={$id} not found";
        continue;
    }
    $summary = (string) ($row['summary_json'] ?? '');
    $ok = ((int) $row['brand_id'] === $BRAND_ID)
        && (string) ($row['source_code'] ?? '') === 'attendance_device_db'
        && (int) ($row['imported_count'] ?? 0) === 7
        && (strpos($summary, '200007') !== false || strpos($summary, 'acknowledged_count') !== false);
    if (!$ok) {
        $errors[] = "sync_run id={$id} failed ownership check";
        continue;
    }
    $verified['hrms_external_attendance_sync_runs'][] = $id;
}

echo "=== PRE-DELETE VERIFICATION ===\n";
echo json_encode(array(
    'verified_counts' => array_map('count', $verified),
    'errors' => $errors,
), JSON_PRETTY_PRINT) . PHP_EOL;

if (!empty($errors)) {
    fwrite(STDERR, "ABORT: verification failed; no deletes performed.\n");
    exit(2);
}

$expectedCounts = array(
    'hrms_attendance_punches' => 7,
    'hrms_daily_attendance' => 4,
    'hrms_external_attendance_imports' => 7,
    'hrms_monthly_attendance_summaries' => 4,
    'hrms_external_device_mappings' => 1,
    'hrms_external_attendance_sync_runs' => 1,
);
foreach ($expectedCounts as $table => $n) {
    if (count($verified[$table]) !== $n) {
        fwrite(STDERR, "ABORT: {$table} verified count " . count($verified[$table]) . " != {$n}\n");
        exit(3);
    }
}

$deleteByIds = function ($table, $ids) use ($db) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (empty($ids)) {
        return 0;
    }
    $db->query('DELETE FROM `' . $table . '` WHERE id IN (' . implode(',', $ids) . ')');
    return (int) $db->affected_rows;
};

// Dependency-safe exact PK order
$order = array(
    'hrms_external_attendance_imports',
    'hrms_attendance_punches',
    'hrms_daily_attendance',
    'hrms_monthly_attendance_summaries',
    'hrms_external_attendance_sync_runs',
    'hrms_external_device_mappings',
);

$deleted = array();
foreach ($order as $table) {
    $deleted[$table] = array(
        'created' => count($verified[$table]),
        'deleted' => $deleteByIds($table, $verified[$table]),
    );
}

// Post-verify leftovers (prefix / exact IDs / device)
$remaining = array(
    'hrms_attendance_punches' => (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_attendance_punches WHERE id IN (171,172,173,174,175,176,177)
         OR external_punch_id LIKE 'attendance_device_db_{$PREFIX}%'
         OR (device_identifier='{$DEVICE}' AND brand_id={$BRAND_ID})"
    )->fetch_assoc()['c'] ?? 0),
    'hrms_daily_attendance' => (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_daily_attendance WHERE id IN (514,515,516,517)
         OR (brand_id={$BRAND_ID} AND user_id IN (3,4,5,7) AND attendance_date='{$TEST_DATE}')"
    )->fetch_assoc()['c'] ?? 0),
    'hrms_external_attendance_imports' => (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_external_attendance_imports WHERE id IN (137,138,139,140,141,142,143)
         OR external_record_id LIKE '{$PREFIX}%'"
    )->fetch_assoc()['c'] ?? 0),
    'hrms_monthly_attendance_summaries' => (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_monthly_attendance_summaries WHERE id IN (52,53,54,55)"
    )->fetch_assoc()['c'] ?? 0),
    'hrms_external_device_mappings' => (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_external_device_mappings WHERE id=56 OR (brand_id={$BRAND_ID} AND external_device_id='{$DEVICE}')"
    )->fetch_assoc()['c'] ?? 0),
    'hrms_external_attendance_sync_runs' => (int) ($db->query(
        "SELECT COUNT(*) AS c FROM hrms_external_attendance_sync_runs WHERE id=59"
    )->fetch_assoc()['c'] ?? 0),
);

$employeesAfter = array();
$employeesUnchanged = true;
foreach ($USER_IDS as $uid) {
    $row = $db->query(
        'SELECT id, factor_user_id, employee_code, display_name, brand_id, branch_id, status FROM hrms_users WHERE id=' . (int) $uid
    )->fetch_assoc();
    $employeesAfter[$uid] = $row;
    if (!$row || $row != $employeesBefore[$uid]) {
        $employeesUnchanged = false;
    }
}

$totalRemaining = array_sum($remaining);
$verdict = ($totalRemaining === 0 && $employeesUnchanged && count($employeesAfter) === 4)
    ? 'CLEANUP COMPLETE — READY FOR SLICE 2'
    : 'CLEANUP INCOMPLETE';

$result = array(
    'verification' => 'PASS',
    'delete_mode' => 'exact_primary_keys_only',
    'per_table' => array(),
    'remaining' => $remaining,
    'POSTMAN_HRMS_EXISTING_test_records_remaining' => $totalRemaining,
    'employees_unchanged' => $employeesUnchanged,
    'employees_after' => $employeesAfter,
    'verdict' => $verdict,
);

foreach ($order as $table) {
    $result['per_table'][$table] = array(
        'created' => $deleted[$table]['created'],
        'deleted' => $deleted[$table]['deleted'],
        'remaining' => $remaining[$table],
    );
}

$outPath = $root . '/writable/logs/postman_hrms_existing_cleanup_report.json';
file_put_contents($outPath, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
echo "Report: {$outPath}\n";
echo $verdict . PHP_EOL;

exit($verdict === 'CLEANUP COMPLETE — READY FOR SLICE 2' ? 0 : 4);
