<?php
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$model = (string) file_get_contents($root . '/app/Models/HRMS/Performance/PerformanceModel.php');
$view = (string) file_get_contents($root . '/app/Views/Hrms/pages/performance/index.php');
$migration = (string) file_get_contents($root . '/Databases/Performance_Workbench_Workflow_Completion.sql');
$pass = 0;
$fail = 0;
function pwc(string $name, bool $ok): void { global $pass, $fail; echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL; $ok ? $pass++ : $fail++; }

pwc('recommendation details use existing recommendation record', strpos($model, "'details_json' => \$this->recommendationDetailsJson") !== false);
pwc('decision details use existing outcome record', strpos($model, "'approved_details_json' => \$this->decisionDetailsJson") !== false);
pwc('supported recommendation types include governed additions', strpos($model, "'bonus','role_change'") !== false && strpos($model, "'no_action'") !== false);
pwc('type-specific server validation exists', strpos($model, 'PIP duration, expectations and review date are required.') !== false && strpos($model, 'Proposed designation is required.') !== false);
pwc('source appraisal name and dates resolve from snapshots or framework', strpos($model, "AS appraisal_name") !== false && strpos($model, 'AS evaluation_from') !== false && strpos($model, 'AS evaluation_to') !== false);
pwc('verification resolves actual verifier identity', strpos($model, 'AS verified_by_name') !== false);
pwc('component calibration preserves original and adjusted scores', strpos($model, "'original_score'=>\$originalComponent") !== false && strpos($model, "'adjusted_score'=>\$adjustedComponent") !== false);
pwc('component calibration requires a reason', strpos($model, 'A reason is required for every calibrated component.') !== false);
pwc('calibration writes a dedicated audit event', strpos($model, 'performance.appraisal.calibrated') !== false);
pwc('workbench separates recommendation decision and execution status', strpos($view, 'Recommendation Status') !== false && strpos($view, 'Decision Status') !== false && strpos($view, 'Execution Status') !== false);
pwc('conditional recommendation UI is present', strpos($view, 'data-rec-panel="pip"') !== false && strpos($view, 'data-rec-panel="training"') !== false);
pwc('execution explicitly remains manual and non-mutating', strpos($view, 'does not silently update Payroll or Employee Master') !== false);
pwc('migration is additive and stores structured workflow metadata', strpos($migration, 'ADD COLUMN details_json') !== false && strpos($migration, 'ADD COLUMN component_adjustments_json') !== false);

echo 'RESULT pass=' . $pass . ' fail=' . $fail . PHP_EOL;
exit($fail === 0 ? 0 : 1);

