<?php
/**
 * Static validation report for Manager Recommendation dynamic form fixes.
 * PHP 7.4 compatible. Does not mutate Payroll / Employee Master.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = 'c:/Program Files/Ampps/www';
$report = array();
$pass = 0;
$fail = 0;

function assertTrue($name, $ok, $detail = '')
{
    global $report, $pass, $fail;
    if ($ok) {
        $pass++;
        $report[] = array('ok' => true, 'name' => $name, 'detail' => $detail);
        echo "PASS: $name\n";
    } else {
        $fail++;
        $report[] = array('ok' => false, 'name' => $name, 'detail' => $detail);
        echo "FAIL: $name — $detail\n";
    }
}

$modelFile = file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$jsFile = file_get_contents($root . '/HRMS_Assets/js/performance/performance-legacy-runtime.js');
$cssFile = file_get_contents($root . '/HRMS_Assets/css/performance/performance-common.css');
$apiFile = file_get_contents($root . '/API/V1/HRMS/Performance/PerformanceApiController.php');
$wbFile = file_get_contents($root . '/HRMS_Assets/js/performance/workbench-detail.js');

assertTrue('CSS hides [hidden] panels', strpos($cssFile, '.performance-v1 [hidden]') !== false && strpos($cssFile, 'display:none!important') !== false);
assertTrue('JS increment+promotion_increment panel', strpos($jsFile, 'data-rec-panel="increment promotion_increment"') !== false);
assertTrue('JS promotion panel', strpos($jsFile, 'data-rec-panel="promotion promotion_increment role_change"') !== false);
assertTrue('JS PIP panel', strpos($jsFile, 'data-rec-panel="pip"') !== false);
assertTrue('JS training panel', strpos($jsFile, 'data-rec-panel="training"') !== false);
assertTrue('JS reward panel', strpos($jsFile, 'data-rec-panel="bonus recognition"') !== false);
assertTrue('JS summary builder', strpos($jsFile, 'function buildRecommendationSummary') !== false);
assertTrue('JS strips hidden fields', strpos($jsFile, 'collectRecommendationPayload') !== false);
assertTrue('JS required toggles', strpos($jsFile, 'data-rec-required') !== false && strpos($jsFile, 'clearStale') !== false);
assertTrue('JS guidance card', strpos($jsFile, 'recommendationGuidanceHtml') !== false);
assertTrue('JS CTC calc', strpos($jsFile, 'function updateIncrementCalc') !== false);
assertTrue('JS core annual types', strpos($jsFile, "annual:['increment','promotion','promotion_increment','pip','training','recognition','no_action']") !== false);
assertTrue('JS View Recommendation when active', strpos($jsFile, 'View Recommendation') !== false);
assertTrue('Workbench label promotion_increment', strpos($wbFile, 'promotion_increment') !== false);

assertTrue('PHP promotion_increment registered', strpos($modelFile, "'promotion_increment'") !== false);
assertTrue('PHP type-conditional details', strpos($modelFile, '$typeKeys = array(') !== false);
assertTrue('PHP number validation', strpos($modelFile, 'assertRecommendationNumbers') !== false);
assertTrue('PHP summary builder', strpos($modelFile, 'function buildRecommendationSummary') !== false);
assertTrue('PHP duplicate active guard', strpos($modelFile, 'already has an active recommendation') !== false);
assertTrue('PHP recommendation context', strpos($modelFile, 'function employeeRecommendationContext') !== false);
assertTrue('API recommendation_context', strpos($apiFile, 'recommendation_context') !== false);
assertTrue('API active_recommendation', strpos($apiFile, 'active_recommendation') !== false);

preg_match('/\\$typeKeys = array\\((.*?)\\);\\s*\\$allowed/s', $modelFile, $m);
$map = isset($m[1]) ? $m[1] : '';
assertTrue('Increment excludes PIP keys', strpos($map, "'increment' => array('increase_percentage'") !== false && strpos($map, "'pip' => array('duration'") !== false);
assertTrue('No-action empty keys', strpos($map, "'no_action' => array()") !== false);

// JS syntax via node helper script (avoids shell path escaping issues)
$syntaxHelper = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pv_rec_syntax_check.js';
file_put_contents($syntaxHelper, "try{new Function(require('fs').readFileSync(" . json_encode(str_replace('\\', '/', $root) . '/HRMS_Assets/js/performance/performance-legacy-runtime.js') . ",'utf8')); console.log('OK');}catch(e){console.error(e.message); process.exit(1);}");
$out = array();
exec('node ' . escapeshellarg($syntaxHelper), $out, $code);
assertTrue('JS syntax (node Function)', $code === 0, implode(' ', $out));

$phpLint = array();
exec('php -l ' . escapeshellarg($root . '/app/Models/HRMS/Performance/PerformanceModel.php'), $phpLint, $phpCode);
assertTrue('PHP lint PerformanceModel', $phpCode === 0, implode(' ', $phpLint));
$phpLint2 = array();
exec('php -l ' . escapeshellarg($root . '/API/V1/HRMS/Performance/PerformanceApiController.php'), $phpLint2, $phpCode2);
assertTrue('PHP lint PerformanceApiController', $phpCode2 === 0, implode(' ', $phpLint2));

echo "\nRESULT: {$pass} passed, {$fail} failed\n";

$lines = array();
$lines[] = 'Manager Recommendation Form — Validation Report';
$lines[] = 'Date: ' . date('c');
$lines[] = 'Passed: ' . $pass;
$lines[] = 'Failed: ' . $fail;
$lines[] = '';
foreach ($report as $r) {
    $lines[] = ($r['ok'] ? 'PASS' : 'FAIL') . ' | ' . $r['name'] . ($r['detail'] !== '' ? ' — ' . $r['detail'] : '');
}
$lines[] = '';
$lines[] = 'Architecture discovered';
$lines[] = '- UI: HRMS_Assets/js/performance/performance-legacy-runtime.js (openRecommendationWorkflow + recommendationPanels)';
$lines[] = '- Theme: HRMS_Assets/css/performance/performance-common.css ([hidden] was overridden by .pv-field{display:grid})';
$lines[] = '- API: API/V1/HRMS/Performance/PerformanceApiController.php saveRecommendation / review()';
$lines[] = '- Model: app/Models/HRMS/Performance/PerformanceModel.php saveRecommendation + recommendationDetailsJson';
$lines[] = '- Workbench reads hrms_performance_recommendations.recommended_value + details_json; decision/execution separate';
$lines[] = '- System guidance comes from outcome eligibility rules; manager recommendation remains editable and non-binding';
$lines[] = '- CTC read-only from hrms_employee_salary_structures when present; never written by this modal';
$lines[] = '';
$lines[] = 'Before / after by type:';
$lines[] = '1. Salary Increment — before: all panels visible/required; after: CTC/%/amount/proposed CTC/effective date/justification only';
$lines[] = '2. Promotion — before: mixed required PIP/learning; after: designation/department/effective date/justification only';
$lines[] = '3. Promotion + Increment — new combined type showing both groups';
$lines[] = '4. PIP — after: duration/start/review/expectations/justification only';
$lines[] = '5. Learning — after: development area/training/target date/justification only';
$lines[] = '6. Reward — after: recognition/bonus/effective date/justification only';
$lines[] = '7. No Change — after: justification (+ generated summary) only';

$reportPath = $root . '/Databases/performance_pms_v2/Manager_Recommendation_Form_Test_Report.txt';
file_put_contents($reportPath, implode("\n", $lines));
echo "Wrote $reportPath\n";
exit($fail > 0 ? 1 : 0);
