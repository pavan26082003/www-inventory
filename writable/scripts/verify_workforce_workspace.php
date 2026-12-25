<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
use App\Services\HRMS\Employees\WorkforceService;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

$wf = new WorkforceService();
$data = $wf->getWorkspaceData(1);
$parity = $data['parity'] ?? array();
$vacs = $data['vacancies'] ?? array();
$plans = 0;
foreach (($data['plans'] ?? array()) as $p) {
    if (($p['status'] ?? '') === 'active') $plans++;
}
echo "positions=" . count($data['positions'] ?? array()) . "\n";
echo "approved=" . ($parity['new_approved_seats'] ?? 0) . " filled=" . ($parity['current_filled'] ?? 0) . " vacant=" . ($parity['current_vacant'] ?? 0) . "\n";
echo "vacancy_rows=" . count($vacs) . " active_plans=" . $plans . "\n";
$rec = (new WorkforcePlanningService())->getWorkforceCoverage(1);
$sum = $rec['summary'] ?? array();
echo "recruitment_hiring_need=" . ($sum['unallocated_hiring_need'] ?? 0) . "\n";
