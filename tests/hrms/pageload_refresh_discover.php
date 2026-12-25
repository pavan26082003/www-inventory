<?php
/**
 * Discover safe existing employees + safe date for PAGELOAD_REFRESH_E2E.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';
use Config\HRMS_Database;

$db = HRMS_Database::connect();
$brandId = 1;
$prefix = 'PAGELOAD_REFRESH_E2E_20260825_';

$sql = "
SELECT u.id, u.factor_user_id, u.employee_code,
  COALESCE(NULLIF(TRIM(u.display_name), ''), CONCAT(COALESCE(u.first_name,''),' ',COALESCE(u.last_name,''))) AS employee_name,
  u.brand_id, u.branch_id, u.status,
  s.id AS shift_id, s.shift_name, s.start_time, s.end_time, s.grace_minutes
FROM hrms_users u
LEFT JOIN hrms_user_shift_assignments usa
  ON usa.user_id=u.id AND usa.brand_id=u.brand_id AND usa.is_current=1 AND usa.status='active'
LEFT JOIN hrms_shifts s ON s.id=usa.shift_id
WHERE u.brand_id={$brandId}
  AND u.status='active'
  AND u.user_type='employee'
  AND u.factor_user_id IS NOT NULL AND u.factor_user_id > 0
  AND u.employee_code NOT LIKE 'ATTAPI_E2E_%'
ORDER BY (s.id IS NULL), u.display_name
LIMIT 30
";
$res = $db->query($sql);
$rows = array();
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}

$prefer = array('Harish Kumar', 'Meena Iyer', 'Neha Reddy', 'Rahul Kumar');
$selected = array();
foreach ($prefer as $name) {
    foreach ($rows as $r) {
        if (stripos((string)$r['employee_name'], $name) !== false && !empty($r['shift_id'])) {
            $selected[(int)$r['id']] = $r;
        }
    }
}
$selected = array_values($selected);
if (count($selected) < 4) {
    foreach ($rows as $r) {
        if (count($selected) >= 4) break;
        if (!empty($r['shift_id'])) $selected[] = $r;
    }
}

$ids = array_map(function ($r) { return (int)$r['id']; }, $selected);
$idList = implode(',', $ids ?: array(0));
$dates = array('2026-08-30', '2026-08-29', '2026-08-28', '2026-08-27', '2026-09-03');
$safe = null;
$report = array();
foreach ($dates as $d) {
    $daily = (int)($db->query("SELECT COUNT(*) c FROM hrms_daily_attendance WHERE brand_id={$brandId} AND attendance_date='{$d}' AND user_id IN ({$idList})")->fetch_assoc()['c'] ?? 0);
    $punches = (int)($db->query("SELECT COUNT(*) c FROM hrms_attendance_punches WHERE brand_id={$brandId} AND user_id IN ({$idList}) AND DATE(punch_time)='{$d}'")->fetch_assoc()['c'] ?? 0);
    $imports = (int)($db->query("SELECT COUNT(*) c FROM hrms_external_attendance_imports WHERE brand_id={$brandId} AND external_record_id LIKE '{$prefix}%'")->fetch_assoc()['c'] ?? 0);
    $report[$d] = compact('daily', 'punches', 'imports');
    if ($safe === null && $daily === 0 && $punches === 0) $safe = $d;
}

echo json_encode(array(
    'selected' => $selected,
    'safe_date' => $safe,
    'date_scan' => $report,
    'attendance_api_base' => getenv('ATTENDANCE_API_BASE_URL') ?: '(not set in CLI)',
), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
