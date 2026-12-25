<?php
/**
 * Read-only verification for employee contextual navigation visibility.
 * Does NOT mutate production records. Prefix used only for synthetic rows if any.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Services\HRMS\HrmsEmployeeSelfServiceNavService;
use App\Services\HRMS\ExitManagement\ExitRequestIntakeService;
use App\Services\HRMS\ExitManagement\ExitStateMachineService;
use Config\HRMS_Database;

$hrms = HRMS_Database::connect();
$nav = new HrmsEmployeeSelfServiceNavService();
$intake = new ExitRequestIntakeService();
$pass = 0;
$fail = 0;

function rec(&$pass, &$fail, $name, $ok, $detail = '')
{
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

function one(mysqli $db, $sql, $params = array())
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return array();
    }
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    return is_array($row) ? $row : array();
}

// Frozen record check
$frozen = one($hrms, "SELECT id, case_number, status, user_id, brand_id FROM hrms_exit_records WHERE case_number='EXIT-2026-000650' LIMIT 1");
rec($pass, $fail, 'FROZEN_EXIT_EXISTS', !empty($frozen['id']), json_encode($frozen));
$frozenStatus = (string) ($frozen['status'] ?? '');
$frozenId = (int) ($frozen['id'] ?? 0);

// Levi
$levi = one($hrms, "SELECT id, brand_id, employee_code, display_name FROM hrms_users WHERE employee_code='EMP-2026-0004' LIMIT 1");
rec($pass, $fail, 'LEVI_FOUND', !empty($levi['id']), json_encode($levi));
$leviId = (int) ($levi['id'] ?? 0);
$brandId = (int) ($levi['brand_id'] ?? 0);

$leviExit = one($hrms, "SELECT id, case_number, status FROM hrms_exit_records WHERE case_number='EXIT-2026-001115' LIMIT 1");
rec($pass, $fail, 'LEVI_EXIT_WITHDRAWN', strtolower((string) ($leviExit['status'] ?? '')) === 'withdrawn', json_encode($leviExit));

$showExit = $nav->canShowEmployeeExitSelfService($brandId, $leviId);
rec($pass, $fail, 'LEVI_EXIT_NAV_HIDDEN', $showExit === false, 'showExit=' . ($showExit ? '1' : '0'));

$showEr = $nav->canShowEmployeeRelationsSelfService($brandId, $leviId);
rec($pass, $fail, 'LEVI_ER_NAV_HIDDEN', $showEr === false, 'showEr=' . ($showEr ? '1' : '0'));

// Subject of ERC-2026-005480 with pending warning
$erc = one($hrms, "SELECT id, brand_id, case_number, primary_subject_user_id, primary_affected_user_id, status FROM hrms_hr_cases WHERE case_number='ERC-2026-005480' LIMIT 1");
rec($pass, $fail, 'ERC_FOUND', !empty($erc['id']), json_encode(array(
    'id' => $erc['id'] ?? null,
    'status' => $erc['status'] ?? null,
    'subject' => $erc['primary_subject_user_id'] ?? null,
    'affected' => $erc['primary_affected_user_id'] ?? null,
)));
$subjectId = (int) ($erc['primary_subject_user_id'] ?? 0);
$ercBrand = (int) ($erc['brand_id'] ?? $brandId);
$showSubjectEr = $subjectId > 0 ? $nav->canShowEmployeeRelationsSelfService($ercBrand, $subjectId) : false;
rec($pass, $fail, 'SUBJECT_PENDING_WARNING_ER_VISIBLE', $showSubjectEr === true, 'subject=' . $subjectId . ' showEr=' . ($showSubjectEr ? '1' : '0'));

// Synthetic terminal / active probes without mutating frozen rows
$terminal = ExitStateMachineService::terminalStatuses();
rec($pass, $fail, 'TERMINAL_VOCAB', in_array('withdrawn', $terminal, true) && in_array('completed', $terminal, true), implode(',', $terminal));

// Cross-brand isolation: other brand should not light up Levi nav
$otherBrand = $brandId + 9999;
rec($pass, $fail, 'CROSS_BRAND_EXIT', $nav->canShowEmployeeExitSelfService($otherBrand, $leviId) === false, '');
rec($pass, $fail, 'CROSS_BRAND_ER', $nav->canShowEmployeeRelationsSelfService($otherBrand, $leviId) === false, '');

// Re-check frozen unchanged
$frozen2 = one($hrms, "SELECT id, status FROM hrms_exit_records WHERE id=? LIMIT 1", array($frozenId));
rec($pass, $fail, 'FROZEN_UNCHANGED', $frozenId > 0 && (string) ($frozen2['status'] ?? '') === $frozenStatus, json_encode($frozen2));

echo PHP_EOL . "TOTAL pass={$pass} fail={$fail}" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
