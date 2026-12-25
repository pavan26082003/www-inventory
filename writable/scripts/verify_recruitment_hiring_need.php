<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

$svc = new WorkforcePlanningService();
$brandId = 1;
$coverage = $svc->getWorkforceCoverage($brandId);
$sum = isset($coverage['summary']) ? $coverage['summary'] : array();
echo "planned=" . ($sum['planned_headcount'] ?? '?') . "\n";
echo "active=" . ($sum['active_headcount'] ?? ($sum['current_active'] ?? '?')) . "\n";
echo "unallocated_hiring_need=" . ($sum['unallocated_hiring_need'] ?? '?') . "\n";
$rows = isset($coverage['rows']) ? $coverage['rows'] : (isset($coverage['plans']) ? $coverage['plans'] : array());
if (!$rows && isset($coverage['items'])) $rows = $coverage['items'];
echo "row_count=" . count($rows) . "\n";
$i = 0;
foreach ($rows as $r) {
    if (++$i > 12) break;
    $need = (int)($r['unallocated_hiring_need'] ?? 0);
    if ($need <= 0 && (string)($r['status'] ?? '') !== 'active') continue;
    echo ($r['department_name'] ?? $r['department_code'] ?? '') . ' / ' .
         ($r['designation_name'] ?? $r['designation_code'] ?? '') .
         ' planned=' . ($r['planned_headcount'] ?? 0) .
         ' need=' . $need . "\n";
}
