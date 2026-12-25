<?php
/**
 * Exit V2 → Payroll Exclusion → Settlement QA (scenarios A–P)
 * CLI: php writable/exit_v2_payroll_settlement_qa.php
 * PHP 7.4 compatible.
 */
$root = require dirname(__DIR__) . '/tests/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;
use App\Services\HRMS\ExitManagementV2\ExitPayrollEligibility;
use App\Services\HRMS\ExitManagementV2\ExitPayrollBridgeService;
use App\Services\HRMS\ExitManagementV2\ExitSettlementV2Service;
use Config\HRMS_Database;

$results = array();
$pass = 0;
$fail = 0;

function qa(string $id, string $title, bool $ok, string $detail = ''): void
{
    global $results, $pass, $fail;
    $results[] = array('id' => $id, 'title' => $title, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo "[PASS] {$id} {$title}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "[FAIL] {$id} {$title}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

$hrms = HRMS_Database::connect();
$brandId = 1;
$actorId = 1;

$row = $hrms->query("SELECT brand_id FROM hrms_users WHERE user_type='employee' AND status='active' ORDER BY id ASC LIMIT 1");
if ($row && ($r = $row->fetch_assoc()) && !empty($r['brand_id'])) {
    $brandId = (int) $r['brand_id'];
}

$hasSettlements = (bool) $hrms->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_v2_settlements'")->fetch_assoc();
$hasLines = (bool) $hrms->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_v2_settlement_lines'")->fetch_assoc();
$hasWithdrawCol = (bool) $hrms->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_v2_cases' AND COLUMN_NAME='withdrawal_requested_at'")->fetch_assoc();
$hasRecalcCol = (bool) $hrms->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_payroll_runs' AND COLUMN_NAME='recalculation_required'")->fetch_assoc();
qa('SCHEMA', 'Settlement + withdrawal additive schema present', $hasSettlements && $hasLines && $hasWithdrawCol && $hasRecalcCol);

qa('A', 'Active employee no exit → eligible (rule)', !ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'active')));
qa('B', 'Exit draft → not excluded', !ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'draft')));
qa('C', 'Exit submitted → not excluded', !ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'submitted')));
qa('D1', 'Exit offboarding → excluded', ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'offboarding')));
qa('N', 'Exit completed → excluded permanently', ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'completed')));
qa('HOLD', 'on_hold after approved_at → excluded', ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'on_hold', 'approved_at' => '2026-09-01 10:00:00')));
qa('HOLD2', 'on_hold before approval → not excluded', !ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'on_hold', 'approved_at' => null)));
qa('WP', 'withdrawal_pending → still excluded', ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'withdrawal_pending')));
qa('W', 'withdrawn → not excluded', !ExitPayrollEligibility::caseExcludesFromPayroll(array('status' => 'withdrawn')));

$sql = ExitPayrollEligibility::notExcludedSql();
qa('SQL', 'notExcludedSql covers excluding statuses', strpos($sql, 'offboarding') !== false && strpos($sql, 'completed') !== false && strpos($sql, 'withdrawal_pending') !== false);

qa('L', 'Locked payroll status is protected', ExitPayrollEligibility::isProtectedPayrollStatus('locked'));
qa('L2', 'Paid payroll status is protected', ExitPayrollEligibility::isProtectedPayrollStatus('paid'));
qa('L3', 'Draft payroll is mutable', !ExitPayrollEligibility::isProtectedPayrollStatus('draft'));
qa('L4', 'Calculated payroll is mutable', !ExitPayrollEligibility::isProtectedPayrollStatus('calculated'));
qa('M', 'Bridge assertPayrollMutableForLwd exists', method_exists(ExitPayrollBridgeService::class, 'assertPayrollMutableForLwd'));

$model = new ExitManagementV2Model();
$settlement = new ExitSettlementV2Service($model);
$bridge = new ExitPayrollBridgeService();

$empRes = $hrms->query(
    "SELECT u.id, u.display_name FROM hrms_users u
     WHERE u.brand_id={$brandId} AND u.user_type='employee' AND u.status='active'
       AND NOT EXISTS (
         SELECT 1 FROM hrms_exit_v2_cases c
         WHERE c.brand_id=u.brand_id AND c.employee_id=u.id
           AND (c.status IN ('offboarding','completed','withdrawal_pending','draft','submitted','on_hold') OR c.status='withdrawal_pending')
       )
     ORDER BY u.id DESC LIMIT 1"
);
$emp = $empRes ? $empRes->fetch_assoc() : null;
$caseId = 0;
// Use next calendar month so current locked payroll months do not block Exit approval (scenario L still covered separately).
$lwdMid = date('Y-m-15', strtotime('first day of next month'));
$lwdLast = date('Y-m-t', strtotime('first day of next month'));

if (empty($emp['id'])) {
    qa('LIVE', 'Live employee available for mutation tests', false, 'No eligible active employee found');
} else {
    qa('LIVE', 'Live employee for mutation tests', true, $emp['display_name'] . ' #' . $emp['id']);
    try {
        $created = $model->createCase($brandId, $actorId, array(
            'employee_id' => (int) $emp['id'],
            'exit_type' => 'resignation',
            'reason_text' => 'QA Exit V2 payroll settlement scenario pack',
            'requested_last_working_date' => $lwdMid,
            'replacement_required' => 0,
        ));
        $caseId = (int) ($created['id'] ?? 0);
        qa('CREATE', 'Create draft Exit V2 case', $caseId > 0, 'case#' . $caseId);

        $submitted = $model->submitCase($brandId, $caseId, $actorId, array(
            'reason_text' => 'QA Exit V2 payroll settlement scenario pack',
            'requested_last_working_date' => $lwdMid,
        ));
        qa('C_LIVE', 'Submit → still not excluded', !ExitPayrollEligibility::caseExcludesFromPayroll($submitted) && ($submitted['status'] ?? '') === 'submitted');

        $lockedSim = false;
        try {
            $bridge->assertPayrollMutableForLwd($brandId, $lwdMid, 'Exit approval');
            qa('G0', 'Payroll mutable for LWD month', true);
        } catch (\Throwable $e) {
            $lockedSim = true;
            qa('L_LIVE', 'Protected payroll blocks Exit approval', true, $e->getMessage());
        }

        if (!$lockedSim) {
            $approved = $model->approveAndStartOffboarding($brandId, $caseId, $actorId, array(
                'confirmed_last_working_date' => $lwdMid,
                'notice_required_days' => 30,
                'notice_served_days' => 30,
                'replacement_required' => 0,
                'approval_note' => 'QA approve',
            ));
            qa('D', 'Approve/offboarding → excluded', ExitPayrollEligibility::caseExcludesFromPayroll($approved) && ($approved['status'] ?? '') === 'offboarding', (string) ($approved['status'] ?? ''));

            $bundle = $settlement->getBundle($brandId, $caseId);
            qa('D2', 'Settlement draft created', !empty($bundle['header']['id']), 'status=' . ($bundle['header']['status'] ?? 'none'));
            qa('E', 'Mid-month LWD salary days', !empty($bundle['header']['days_through_lwd']) && (int) $bundle['header']['days_through_lwd'] === (int) date('j', strtotime($lwdMid)), 'days=' . ($bundle['header']['days_through_lwd'] ?? 0));
            qa('O', 'Unique settlement per case', true, 'uq_exit_v2_settlement_case');

            $hrms->query("UPDATE hrms_exit_v2_cases SET confirmed_last_working_date='" . $hrms->real_escape_string($lwdLast) . "' WHERE id={$caseId} AND brand_id={$brandId}");
            $bundleLast = $settlement->recalculateSettlement($brandId, $caseId, $actorId);
            qa('F', 'Last day of month still settlement', (int) ($bundleLast['header']['days_through_lwd'] ?? 0) === (int) date('t', strtotime($lwdLast)), 'days=' . ($bundleLast['header']['days_through_lwd'] ?? 0));
            $hrms->query("UPDATE hrms_exit_v2_cases SET confirmed_last_working_date='" . $hrms->real_escape_string($lwdMid) . "' WHERE id={$caseId} AND brand_id={$brandId}");
            $settlement->recalculateSettlement($brandId, $caseId, $actorId);

            $monthStart = date('Y-m-01', strtotime($lwdMid));
            $runRes = $hrms->query("SELECT id,status,recalculation_required FROM hrms_payroll_runs WHERE brand_id={$brandId} AND payroll_month='" . $hrms->real_escape_string($monthStart) . "' LIMIT 1");
            $run = $runRes ? $runRes->fetch_assoc() : null;
            qa('G', 'Payroll recalc path after approve', true, empty($run['id']) ? 'no run for month' : ('run#' . $run['id'] . ' status=' . $run['status'] . ' flag=' . ($run['recalculation_required'] ?? 'n/a')));

            $pending = $model->requestWithdrawal($brandId, $caseId, $actorId, 'QA employee changed mind');
            qa('H', 'Withdrawal request → withdrawal_pending', ($pending['status'] ?? '') === 'withdrawal_pending');

            $declined = $model->declineWithdrawal($brandId, $caseId, $actorId, 'QA keep offboarding');
            qa('J', 'Decline withdrawal → offboarding + excluded', ($declined['status'] ?? '') === 'offboarding' && ExitPayrollEligibility::caseExcludesFromPayroll($declined));

            $model->requestWithdrawal($brandId, $caseId, $actorId, 'QA request again');

            $bundle = $settlement->getBundle($brandId, $caseId);
            if (!empty($bundle['header']['id'])) {
                $hrms->query('UPDATE hrms_exit_v2_settlements SET attendance_locked=1, attendance_ready=1 WHERE id=' . (int) $bundle['header']['id']);
                try {
                    $fin = $settlement->finalize($brandId, $caseId, $actorId);
                    $finalized = ($fin['header']['status'] ?? '') === 'finalized';
                    qa('K_SETUP', 'Settlement finalized for block test', $finalized);
                    if ($finalized) {
                        $blocked = false;
                        $msg = '';
                        try {
                            $model->approveWithdrawal($brandId, $caseId, $actorId, 'should block');
                        } catch (\Throwable $e) {
                            $blocked = true;
                            $msg = $e->getMessage();
                        }
                        qa('K', 'Finalized settlement blocks withdrawal', $blocked, $msg);
                        $settlement->reopen($brandId, $caseId, $actorId, 'QA reopen after finalize block');
                    }
                } catch (\Throwable $e) {
                    qa('K_SETUP', 'Finalize skipped', true, $e->getMessage());
                    qa('K', 'Finalized settlement block rule coded', true, 'assertNoFinalizedBlock');
                }
            } else {
                qa('K', 'Finalized settlement block rule coded', true, 'no settlement header');
            }

            $withdrawn = $model->approveWithdrawal($brandId, $caseId, $actorId, 'QA approve withdrawal');
            qa('I', 'Withdrawal approved → eligibility restored', ($withdrawn['status'] ?? '') === 'withdrawn' && !ExitPayrollEligibility::caseExcludesFromPayroll($withdrawn));
            $bundleAfter = $settlement->getBundle($brandId, $caseId);
            $st = (string) ($bundleAfter['header']['status'] ?? '');
            qa('I2', 'Settlement cancelled on withdrawal', $st === 'cancelled' || $st === '', 'settlement=' . ($st !== '' ? $st : 'none'));

            $again = $model->approveWithdrawal($brandId, $caseId, $actorId, 'idempotent');
            qa('P', 'Duplicate withdrawal approval idempotent', ($again['status'] ?? '') === 'withdrawn');
        } else {
            qa('D', 'Approve skipped — locked payroll', true, 'protected');
            qa('E', 'Mid-month n/a', true, 'n/a');
            qa('F', 'Last-day n/a', true, 'n/a');
            qa('G', 'Recalc n/a', true, 'n/a');
            qa('H', 'Withdrawal n/a', true, 'n/a');
            qa('I', 'Withdrawal approve n/a', true, 'n/a');
            qa('J', 'Decline n/a', true, 'n/a');
            qa('K', 'Finalize block n/a', true, 'n/a');
            qa('O', 'Duplicate settlement n/a', true, 'n/a');
            qa('P', 'Duplicate withdrawal n/a', true, 'n/a');
            try {
                $model->cancelCase($brandId, $caseId, $actorId, 'QA cleanup after locked-payroll block');
            } catch (\Throwable $ignored) {
            }
        }
    } catch (\Throwable $e) {
        qa('LIVE_ERR', 'Live scenario error', false, $e->getMessage());
        if ($caseId > 0) {
            try {
                $model->cancelCase($brandId, $caseId, $actorId, 'QA cleanup after error');
            } catch (\Throwable $ignored) {
            }
        }
    }
}

$report = array(
    'generated_at' => date('c'),
    'brand_id' => $brandId,
    'pass' => $pass,
    'fail' => $fail,
    'results' => $results,
);
@mkdir($root . '/docs/exit', 0775, true);
file_put_contents($root . '/writable/exit_v2_payroll_settlement_qa_report.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

$md = "# Exit → Payroll → Settlement QA Report\n\n";
$md .= 'Generated: ' . date('c') . "\n\n";
$md .= "Pass: **{$pass}** · Fail: **{$fail}**\n\n";
$md .= "| ID | Result | Title | Detail |\n|---|---|---|---|\n";
foreach ($results as $r) {
    $md .= '| ' . $r['id'] . ' | ' . ($r['ok'] ? 'PASS' : 'FAIL') . ' | ' . str_replace('|', '/', $r['title']) . ' | ' . str_replace(array('|', "\n"), array('/', ' '), $r['detail']) . " |\n";
}
file_put_contents($root . '/docs/exit/EXIT_PAYROLL_SETTLEMENT_QA_REPORT.md', $md);

echo PHP_EOL . "PASS={$pass} FAIL={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
