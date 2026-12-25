<?php
/** READ-ONLY: reproduce the Employee Readiness KPI card values as the page renders them. */
error_reporting(E_ALL & ~E_DEPRECATED);
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';

$svc = new \App\Services\HRMS\Employees\WorkforceService();
$data = $svc->getWorkspaceData(1);

$readiness = isset($data['readiness']) && is_array($data['readiness']) ? $data['readiness'] : array();
echo "readiness.status = " . (string) ($readiness['status'] ?? 'MISSING') . "\n";
echo "readiness.blocker_count = " . (string) ($readiness['blocker_count'] ?? 'MISSING') . "\n";
$er = isset($readiness['employee_readiness']) && is_array($readiness['employee_readiness']) ? $readiness['employee_readiness'] : array();
echo "employee_readiness present = " . (empty($er) ? 'NO' : 'YES') . "\n";
$sum = isset($er['summary']) && is_array($er['summary']) ? $er['summary'] : array();
echo "SUMMARY CARDS:\n" . json_encode($sum, JSON_PRETTY_PRINT) . "\n";
echo "rows = " . count(isset($er['employees']) ? $er['employees'] : array()) . "\n";
echo "\nOTHER KPI SOURCES:\n";
echo "summary = " . json_encode(isset($data['summary']) ? $data['summary'] : array(), JSON_PRETTY_PRINT) . "\n";
echo "vacancy count = " . count(isset($data['vacancies']) ? $data['vacancies'] : array()) . "\n";
echo "positions = " . count(isset($data['positions']) ? $data['positions'] : array()) . "\n";
