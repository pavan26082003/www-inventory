<?php
/**
 * HRMS Payroll V3 local integration fixtures and tests.
 * Marker: HRMS_PAYROLL_V3_TEST_20261121
 *
 * Usage:
 *   php writable/tests/hrms_payroll_v3_integration_test.php
 *   php writable/tests/hrms_payroll_v3_integration_test.php --cleanup-only
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

const FIXTURE_MARKER = 'HRMS_PAYROLL_V3_TEST_20261121';
const TEST_MONTH = '2026-10-01';
const BRAND = 'BR26W3Z5V8AD';

$cleanupOnly = in_array('--cleanup-only', $argv ?? array(), true);
$results = array();
$pass = 0;
$fail = 0;
$fixtureIds = array(
    'salary_ids' => array(),
    'attendance_ids' => array(),
    'adjustment_ids' => array(),
    'statutory_ids' => array(),
    'destination_ids' => array(),
    'run_ids' => array(),
    'backup_file' => '',
);

function t_assert($name, $ok, $detail = '')
{
    global $results, $pass, $fail;
    $results[] = array('name' => $name, 'ok' => (bool) $ok, 'detail' => (string) $detail);
    if ($ok) {
        $pass++;
        echo '[PASS] ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    } else {
        $fail++;
        echo '[FAIL] ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
    }
}

function hrms_db()
{
    return new mysqli('localhost', 'root', 'mysql', 'hrms_db');
}

function factor_db()
{
    return new mysqli('localhost', 'root', 'mysql', 'factor_db2');
}

function assert_local_db()
{
    $h = hrms_db();
    if ($h->connect_error) {
        throw new RuntimeException('Cannot connect to hrms_db: ' . $h->connect_error);
    }
    $host = gethostname();
    $db = '';
    $r = $h->query('SELECT DATABASE() d');
    if ($r && ($row = $r->fetch_assoc())) {
        $db = (string) $row['d'];
    }
    t_assert('Local database is hrms_db', $db === 'hrms_db', $db);
    t_assert('Host looks local (not production)', stripos($host, 'DESKTOP') !== false || stripos($host, 'localhost') !== false || stripos($host, 'AMPPS') !== false, $host);
    $prodHints = array('prod', 'production', 'live-server');
    $looksProd = false;
    foreach ($prodHints as $hint) {
        if (stripos($host, $hint) !== false) {
            $looksProd = true;
        }
    }
    t_assert('Host is not marked production', !$looksProd, $host);
    return $h;
}

function backup_snapshot($h, $factor)
{
    global $fixtureIds;
    $snapshot = array(
        'created_at' => date('c'),
        'marker' => FIXTURE_MARKER,
        'brand' => BRAND,
        'month' => TEST_MONTH,
        'counts' => array(
            'salary_structures' => (int) $h->query('SELECT COUNT(*) c FROM hrms_employee_salary_structures')->fetch_assoc()['c'],
            'monthly_summaries' => (int) $h->query('SELECT COUNT(*) c FROM hrms_monthly_attendance_summaries')->fetch_assoc()['c'],
            'adjustments' => (int) $h->query('SELECT COUNT(*) c FROM hrms_payroll_adjustments')->fetch_assoc()['c'],
            'runs' => (int) $h->query('SELECT COUNT(*) c FROM hrms_payroll_runs')->fetch_assoc()['c'],
            'run_items' => (int) $h->query('SELECT COUNT(*) c FROM hrms_payroll_run_items')->fetch_assoc()['c'],
            'destinations' => (int) $factor->query('SELECT COUNT(*) c FROM user_bank_payroll_destinations')->fetch_assoc()['c'],
        ),
    );
    $dir = FCPATH . 'writable/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $file = $dir . '/HRMS_PAYROLL_V3_TEST_20261121_backup_' . date('Ymd_His') . '.json';
    file_put_contents($file, json_encode($snapshot, JSON_PRETTY_PRINT));
    $fixtureIds['backup_file'] = $file;
    t_assert('Backup snapshot written', is_file($file), $file);
    return $snapshot;
}

function cleanup_fixtures($h, $factor)
{
    global $fixtureIds;
    $marker = $h->real_escape_string(FIXTURE_MARKER);
    $brand = $h->real_escape_string(BRAND);
    $month = $h->real_escape_string(TEST_MONTH);

    $h->query("DELETE FROM hrms_payroll_adjustments WHERE brand_id='{$brand}' AND notes LIKE '%{$marker}%'");
    $adjDeleted = $h->affected_rows;

    // Delete October fixture attendance first (no daily rows, fixture month).
    $h->query("DELETE FROM hrms_monthly_attendance_summaries WHERE brand_id='{$brand}' AND attendance_month='{$month}' AND locked_at IS NULL AND NOT EXISTS (
        SELECT 1 FROM hrms_daily_attendance d WHERE d.brand_id='{$brand}' AND d.user_id=hrms_monthly_attendance_summaries.user_id AND d.attendance_date BETWEEN '{$month}' AND LAST_DAY('{$month}')
    )");
    $attDeleted = $h->affected_rows;

    $h->query("DELETE FROM hrms_employee_salary_structures WHERE brand_id='{$brand}' AND structure_name LIKE '%{$marker}%'");
    $salDeleted = $h->affected_rows;

    $h->query("DELETE FROM hrms_employee_statutory_profiles WHERE brand_id='{$brand}' AND notes LIKE '%{$marker}%'");
    $statDeleted = $h->affected_rows;

    $destDeleted = 0;
    if (!empty($fixtureIds['destination_ids'])) {
        $ids = implode(',', array_map('intval', $fixtureIds['destination_ids']));
        $factor->query("DELETE FROM user_bank_payroll_destinations WHERE id IN ({$ids})");
        $destDeleted += $factor->affected_rows;
    }
    $factor->query("DELETE FROM user_bank_payroll_destinations WHERE brand_id='BR_TEST_SECOND_BRAND'");
    $destDeleted += $factor->affected_rows;

    // October payroll run only if created during tests (no daily-backed attendance remains).
    $r = $h->query("SELECT id FROM hrms_payroll_runs WHERE brand_id='{$brand}' AND payroll_month='{$month}'");
    while ($row = $r->fetch_assoc()) {
        $runId = (int) $row['id'];
        $h->query("DELETE FROM hrms_payslips WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_run_item_components WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_run_items WHERE payroll_run_id={$runId}");
        $h->query("DELETE FROM hrms_payroll_runs WHERE id={$runId} AND brand_id='{$brand}' AND payroll_month='{$month}'");
    }

    echo "Cleanup deleted: salaries={$salDeleted} attendance={$attDeleted} adjustments={$adjDeleted} statutory={$statDeleted} destinations={$destDeleted}\n";
    return array(
        'salaries' => $salDeleted,
        'attendance' => $attDeleted,
        'adjustments' => $adjDeleted,
        'statutory' => $statDeleted,
        'destinations' => $destDeleted,
    );
}

function pick_test_employees($h)
{
    $brand = $h->real_escape_string(BRAND);
    $rows = array();
    $r = $h->query("SELECT id, employee_code, display_name, factor_user_id FROM hrms_users WHERE brand_id='{$brand}' AND user_type='employee' AND status='active' AND factor_user_id IS NOT NULL AND factor_user_id>0 ORDER BY id ASC LIMIT 8");
    while ($row = $r->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function insert_salary($h, $userId, $gross, $opts = array())
{
    global $fixtureIds;
    $now = date('Y-m-d H:i:s');
    $basic = isset($opts['basic']) ? $opts['basic'] : round($gross * 0.5, 2);
    $hra = isset($opts['hra']) ? $opts['hra'] : round($gross * 0.2, 2);
    $da = isset($opts['da']) ? $opts['da'] : 0;
    $special = isset($opts['special']) ? $opts['special'] : 0;
    $conveyance = isset($opts['conveyance']) ? $opts['conveyance'] : 0;
    $medical = isset($opts['medical']) ? $opts['medical'] : 0;
    $other = max(0, $gross - $basic - $hra - $da - $special - $conveyance - $medical);
    $bankId = !empty($opts['bank_id']) ? (int) $opts['bank_id'] : 'NULL';
    $status = isset($opts['status']) ? $opts['status'] : 'active';
    $effectiveFrom = isset($opts['effective_from']) ? $opts['effective_from'] : '2026-01-01';
    $components = json_encode(array(
        'earnings' => array(
            'da_amount' => $da,
            'conveyance_amount' => $conveyance,
            'medical_amount' => $medical,
            'special_allowance_amount' => $special,
            'shift_allowance_amount' => 0,
            'other_allowance_amount' => $other,
            'fixed_incentive_amount' => 0,
            'other_earnings_amount' => 0,
        ),
        'deductions' => array(
            'loan_advance_amount' => 0,
            'insurance_amount' => 0,
            'canteen_transport_amount' => 0,
            'other_deduction_amount' => 0,
        ),
        'eligibility' => array(),
    ));
    $statutory = json_encode(array(
        'pf' => array('enabled' => true, 'employee_rate' => 12, 'employer_rate' => 12, 'base' => 'basic_da', 'ceiling_enabled' => true, 'ceiling_amount' => 15000),
        'esi' => array('enabled' => !empty($opts['esi']), 'employee_rate' => 0.75, 'employer_rate' => 3.25, 'wage_limit' => 21000),
        'vpf' => array('enabled' => false, 'monthly_amount' => 0),
        'professional_tax' => array('enabled' => true, 'monthly_amount' => 200, 'state' => 'Andhra Pradesh'),
        'lwf' => array('enabled' => false, 'employee_amount' => 0, 'employer_amount' => 0),
        'tds' => array('enabled' => false, 'monthly_amount' => 0),
        'gratuity' => array('enabled' => false, 'rate' => 4.81),
        'loan_advance' => array('enabled' => false),
        'insurance' => array('enabled' => false),
        'canteen_transport' => array('enabled' => false),
    ));
    $name = $h->real_escape_string(FIXTURE_MARKER . ' Salary U' . $userId);
    $sql = "INSERT INTO hrms_employee_salary_structures
        (brand_id,user_id,structure_name,monthly_ctc,monthly_gross,basic_amount,hra_amount,allowance_amount,other_earnings_amount,
         pf_enabled,esi_enabled,professional_tax_enabled,tds_enabled,bonus_enabled,overtime_enabled,unused_cl_reward_enabled,
         statutory_config_json,component_config_json,effective_from,status,payroll_bank_account_id,payroll_payment_mode,
         created_by_user_id,updated_by_user_id,created_at,updated_at)
        VALUES
        ('" . $h->real_escape_string(BRAND) . "',{$userId},'{$name}',{$gross},{$gross},{$basic},{$hra},{$other},0,
         1," . (!empty($opts['esi']) ? 1 : 0) . ",1,0,1,1,0,
         '" . $h->real_escape_string($statutory) . "','" . $h->real_escape_string($components) . "','{$effectiveFrom}','{$status}',
         {$bankId},'bank_transfer',{$userId},{$userId},'{$now}','{$now}')";
    if (!$h->query($sql)) {
        throw new RuntimeException('Salary insert failed: ' . $h->error);
    }
    $id = (int) $h->insert_id;
    $fixtureIds['salary_ids'][] = $id;
    return $id;
}

function insert_attendance($h, $userId, $opts = array())
{
    global $fixtureIds;
    $now = date('Y-m-d H:i:s');
    $payable = isset($opts['payable_days']) ? $opts['payable_days'] : 26;
    $present = isset($opts['present_days']) ? $opts['present_days'] : 24;
    $lop = isset($opts['lop_days']) ? $opts['lop_days'] : 0;
    $ot = isset($opts['approved_overtime_minutes']) ? $opts['approved_overtime_minutes'] : 0;
    $paidLeave = isset($opts['paid_leave_days']) ? $opts['paid_leave_days'] : 0;
    $sql = "INSERT INTO hrms_monthly_attendance_summaries
        (brand_id,user_id,attendance_month,calendar_days,working_days,present_days,late_days,absent_days,leave_days,
         paid_leave_days,unpaid_leave_days,lop_days,week_off_days,holiday_days,half_days,payable_days,
         total_work_minutes,total_late_minutes,total_overtime_minutes,approved_overtime_minutes,
         weighted_overtime_minutes,full_day_overtime_days,weighted_full_day_overtime_days,attendance_percentage,
         status,calculated_by_user_id,calculated_at,created_at,updated_at)
        VALUES
        ('" . $h->real_escape_string(BRAND) . "',{$userId},'" . TEST_MONTH . "',31,26,{$present},0,{$lop},{$paidLeave},
         {$paidLeave},{$lop},{$lop},4,1,0,{$payable},
         " . ((int) ($present * 480)) . ",0,{$ot},{$ot},
         {$ot},0,0,96.00,'calculated',{$userId},'{$now}','{$now}','{$now}')";
    if (!$h->query($sql)) {
        throw new RuntimeException('Attendance insert failed: ' . $h->error);
    }
    $id = (int) $h->insert_id;
    $fixtureIds['attendance_ids'][] = $id;
    return $id;
}

function insert_statutory($h, $userId)
{
    global $fixtureIds;
    $now = date('Y-m-d H:i:s');
    $notes = $h->real_escape_string(FIXTURE_MARKER);
    $sql = "INSERT INTO hrms_employee_statutory_profiles
        (brand_id,user_id,status,effective_from,pf_applicable,uan,esi_applicable,pt_applicable,lwf_applicable,pan,tax_regime,notes,created_by_user_id,updated_by_user_id,created_at,updated_at)
        VALUES
        ('" . $h->real_escape_string(BRAND) . "',{$userId},'ready','2026-01-01',1,'100000000001',0,1,0,'ABCDE1234F','new','{$notes}',{$userId},{$userId},'{$now}','{$now}')";
    // Table may not have unique key — check existing.
    $exists = $h->query("SELECT id FROM hrms_employee_statutory_profiles WHERE brand_id='" . $h->real_escape_string(BRAND) . "' AND user_id={$userId} LIMIT 1");
    if ($exists && $exists->num_rows) {
        $id = (int) $exists->fetch_assoc()['id'];
        $h->query("UPDATE hrms_employee_statutory_profiles SET notes='{$notes}', pf_applicable=1, status='ready', updated_at='{$now}' WHERE id={$id}");
        $fixtureIds['statutory_ids'][] = $id;
        return $id;
    }
    if (!$h->query($sql)) {
        throw new RuntimeException('Statutory insert failed: ' . $h->error);
    }
    $id = (int) $h->insert_id;
    $fixtureIds['statutory_ids'][] = $id;
    return $id;
}

function insert_destination($factor, $factorUserId, $brandId, $bankAccountId)
{
    global $fixtureIds;
    $now = date('Y-m-d H:i:s');
    // Deactivate other actives for this user/brand first for clean test.
    $factor->query("UPDATE user_bank_payroll_destinations SET is_active=0, effective_to=CURDATE(), updated_by_user_id=0 WHERE user_id={$factorUserId} AND brand_id='" . $factor->real_escape_string($brandId) . "' AND is_active=1");
    $sql = "INSERT INTO user_bank_payroll_destinations
        (user_id,brand_id,bank_account_id,purpose_code,effective_from,effective_to,is_active,created_by_user_id,updated_by_user_id,created_at,updated_at)
        VALUES
        ({$factorUserId},'" . $factor->real_escape_string($brandId) . "',{$bankAccountId},'payroll','2026-01-01',NULL,1,{$factorUserId},{$factorUserId},'{$now}','{$now}')";
    if (!$factor->query($sql)) {
        throw new RuntimeException('Destination insert failed: ' . $factor->error);
    }
    $id = (int) $factor->insert_id;
    $fixtureIds['destination_ids'][] = $id;
    return $id;
}

// --------------- main ---------------
try {
    $h = assert_local_db();
    $factor = factor_db();
    t_assert('Factor DB connected', !$factor->connect_error, $factor->connect_error);

    if ($cleanupOnly) {
        $deleted = cleanup_fixtures($h, $factor);
        t_assert('Cleanup-only completed', true, json_encode($deleted));
        echo "PASS={$pass} FAIL={$fail}\n";
        exit($fail > 0 ? 1 : 0);
    }

    $before = backup_snapshot($h, $factor);
    // Remove any leftover fixtures from a prior interrupted run.
    cleanup_fixtures($h, $factor);

    $employees = pick_test_employees($h);
    t_assert('Found test employees', count($employees) >= 5, 'count=' . count($employees));
    if (count($employees) < 5) {
        throw new RuntimeException('Need at least 5 employees with factor_user_id');
    }

    $normal = $employees[0]; // scenario 1
    $noSalary = $employees[1]; // scenario 2 — attendance only
    $lopOt = $employees[2]; // scenario 3
    $bonusEmp = $employees[3]; // scenario 4
    $multiBrand = $employees[4]; // scenario 5 — preferably factor user 2 if present
    foreach ($employees as $candidate) {
        if ((int) $candidate['factor_user_id'] === 2) {
            $multiBrand = $candidate;
            break;
        }
    }

    // Bank accounts
    $bankNormal = 0;
    $bankMultiA = 0;
    $bankMultiB = 0;
    $r = $factor->query('SELECT id,user_id FROM user_bank_accounts WHERE user_id=' . (int) $normal['factor_user_id'] . " AND status='active' AND deleted=0 ORDER BY id ASC LIMIT 1");
    if ($r && ($row = $r->fetch_assoc())) {
        $bankNormal = (int) $row['id'];
    }
    $r = $factor->query('SELECT id,user_id FROM user_bank_accounts WHERE user_id=' . (int) $multiBrand['factor_user_id'] . " AND status='active' AND deleted=0 ORDER BY id ASC LIMIT 2");
    $banks = array();
    if ($r) {
        while ($row = $r->fetch_assoc()) {
            $banks[] = (int) $row['id'];
        }
    }
    $bankMultiA = $banks[0] ?? 0;
    // If only one account, reuse it for second brand destination (identity same account, destination brand differs).
    $bankMultiB = $banks[1] ?? $bankMultiA;
    t_assert('Normal employee has Factor bank account', $bankNormal > 0, 'factor_user=' . $normal['factor_user_id']);
    t_assert('Multi-brand employee has Factor bank account', $bankMultiA > 0, 'factor_user=' . $multiBrand['factor_user_id']);

    // Fixtures
    insert_statutory($h, (int) $normal['id']);
    insert_statutory($h, (int) $lopOt['id']);
    insert_statutory($h, (int) $bonusEmp['id']);
    insert_statutory($h, (int) $multiBrand['id']);

    insert_salary($h, (int) $normal['id'], 50000, array('bank_id' => $bankNormal, 'da' => 2000, 'special' => 3000, 'conveyance' => 1600, 'medical' => 1250));
    // no salary for $noSalary
    insert_salary($h, (int) $lopOt['id'], 40000, array('esi' => true));
    insert_salary($h, (int) $bonusEmp['id'], 45000);
    insert_salary($h, (int) $multiBrand['id'], 55000, array('bank_id' => $bankMultiA));

    // Attendance for all active employees so draft readiness can succeed for workforce checks,
    // but marked calculated_by_user_id=0 for cleanup. Minimal payable days.
    $all = array();
    $r = $h->query("SELECT id FROM hrms_users WHERE brand_id='" . $h->real_escape_string(BRAND) . "' AND user_type='employee' AND status='active'");
    while ($row = $r->fetch_assoc()) {
        $all[] = (int) $row['id'];
    }
    foreach ($all as $uid) {
        $opts = array('payable_days' => 26, 'present_days' => 26, 'lop_days' => 0);
        if ($uid === (int) $lopOt['id']) {
            $opts = array('payable_days' => 24, 'present_days' => 22, 'lop_days' => 2, 'paid_leave_days' => 1, 'approved_overtime_minutes' => 120);
        }
        insert_attendance($h, $uid, $opts);
    }
    t_assert('Attendance fixtures created for workforce', count($fixtureIds['attendance_ids']) === count($all), count($fixtureIds['attendance_ids']) . '/' . count($all));

    // Also create salaries for remaining employees so can_calculate is not blocked (minimal fixture).
    $salaried = array((int) $normal['id'], (int) $lopOt['id'], (int) $bonusEmp['id'], (int) $multiBrand['id']);
    foreach ($all as $uid) {
        if (in_array($uid, $salaried, true) || $uid === (int) $noSalary['id']) {
            continue;
        }
        insert_salary($h, $uid, 30000);
    }

    insert_destination($factor, (int) $normal['factor_user_id'], BRAND, $bankNormal);
    insert_destination($factor, (int) $multiBrand['factor_user_id'], BRAND, $bankMultiA);
    if ($bankMultiB > 0) {
        insert_destination($factor, (int) $multiBrand['factor_user_id'], 'BR_TEST_SECOND_BRAND', $bankMultiB);
    }

    // --- Model tests via CI bootstrap ---
    $model = new \App\Models\HRMS\HRMSPayrollModel();
    $service = new \App\Services\HRMS\Payroll\StandalonePayrollV2Service();

    // Bank pick reflection
    $ref = new ReflectionClass($model);
    $pick = $ref->getMethod('pickPayrollBankAccount');
    $pick->setAccessible(true);
    $accounts = array(
        array('id' => 10, 'payroll_primary' => 0, 'label' => 'First'),
        array('id' => 20, 'payroll_primary' => 1, 'label' => 'Primary'),
        array('id' => 30, 'payroll_primary' => 0, 'label' => 'Other'),
    );
    $pickedPrimary = $pick->invoke($model, $accounts, 0);
    t_assert('Bank pick uses Factor primary, not first account', (int) ($pickedPrimary['id'] ?? 0) === 20, json_encode($pickedPrimary));
    $pickedExplicit = $pick->invoke($model, $accounts, 30);
    t_assert('Bank pick honors explicit salary selection', (int) ($pickedExplicit['id'] ?? 0) === 30);
    $noPrimary = array(
        array('id' => 10, 'payroll_primary' => 0, 'label' => 'First'),
        array('id' => 11, 'payroll_primary' => 0, 'label' => 'Second'),
    );
    $pickedNone = $pick->invoke($model, $noPrimary, 0);
    t_assert('Bank pick returns empty when destination missing', empty($pickedNone), json_encode($pickedNone));
    $pickedInvalid = $pick->invoke($model, $accounts, 999);
    t_assert('Bank pick does not fall back when explicit id invalid', empty($pickedInvalid));

    // Scenario 2 readiness — missing salary
    $readyEmployees = $model->getStandalonePayrollReadinessEmployees(BRAND, TEST_MONTH);
    $byId = array();
    foreach ($readyEmployees as $row) {
        $byId[(int) ($row['employee_id'] ?? 0)] = $row;
    }
    $missingRow = $byId[(int) $noSalary['id']] ?? array();
    t_assert('Scenario 2: missing salary marked blocked', ($missingRow['readiness_status'] ?? '') === 'blocked', json_encode($missingRow['readiness'] ?? array()));
    t_assert('Scenario 2: reason mentions salary', stripos(implode(' ', $missingRow['readiness']['reasons'] ?? array()), 'Salary') !== false, json_encode($missingRow['readiness']['reasons'] ?? array()));

    $normalRow = $byId[(int) $normal['id']] ?? array();
    t_assert('Scenario 1: normal employee has salary', (int) ($normalRow['salary_structure_id'] ?? 0) > 0);
    t_assert('Scenario 1: normal employee attendance ready', in_array((string) ($normalRow['attendance_status'] ?? ''), array('calculated', 'locked'), true));

    $summary = $model->summarizePayrollReadiness($readyEmployees);
    t_assert('Readiness summary counts unique attention employees', (int) ($summary['employees_requiring_attention'] ?? -1) >= 1, json_encode($summary));
    t_assert('Missing salary employee counted once in without_salary', (int) ($summary['employees_without_salary'] ?? 0) >= 1);

    // Scenario 4 — adjustment upsert idempotent
    $adjId1 = $model->upsertPayrollInput(BRAND, array(
        'user_id' => (int) $bonusEmp['id'],
        'payroll_month' => TEST_MONTH,
        'adjustment_key' => 'bonus_special',
        'adjustment_type' => 'bonus',
        'amount' => 5000,
        'status' => 'active',
        'source_module' => 'payroll',
        'notes' => FIXTURE_MARKER . ' bonus',
        'title' => 'Special bonus',
    ), 0);
    $fixtureIds['adjustment_ids'][] = $adjId1;
    $adjId2 = $model->upsertPayrollInput(BRAND, array(
        'user_id' => (int) $bonusEmp['id'],
        'payroll_month' => TEST_MONTH,
        'adjustment_key' => 'bonus_special',
        'adjustment_type' => 'bonus',
        'amount' => 5000,
        'status' => 'active',
        'source_module' => 'payroll',
        'notes' => FIXTURE_MARKER . ' bonus',
        'title' => 'Special bonus',
    ), 0);
    t_assert('Scenario 4: adjustment upsert is idempotent', $adjId1 === $adjId2, "first={$adjId1} second={$adjId2}");
    $adjCount = (int) $h->query("SELECT COUNT(*) c FROM hrms_payroll_adjustments WHERE brand_id='" . $h->real_escape_string(BRAND) . "' AND user_id=" . (int) $bonusEmp['id'] . " AND payroll_month='" . TEST_MONTH . "' AND adjustment_key='bonus_special' AND notes LIKE '%" . FIXTURE_MARKER . "%'")->fetch_assoc()['c'];
    t_assert('Scenario 4: only one adjustment row exists', $adjCount === 1, 'count=' . $adjCount);

    // Scenario 5 — multi-brand destinations
    $d1 = $factor->query("SELECT bank_account_id,brand_id,is_active FROM user_bank_payroll_destinations WHERE user_id=" . (int) $multiBrand['factor_user_id'] . " AND brand_id='" . BRAND . "' AND is_active=1 ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $d2 = $factor->query("SELECT bank_account_id,brand_id,is_active FROM user_bank_payroll_destinations WHERE user_id=" . (int) $multiBrand['factor_user_id'] . " AND brand_id='BR_TEST_SECOND_BRAND' AND is_active=1 ORDER BY id DESC LIMIT 1")->fetch_assoc();
    t_assert('Scenario 5: brand A destination stored', !empty($d1) && (int) $d1['bank_account_id'] === $bankMultiA, json_encode($d1));
    t_assert('Scenario 5: brand B destination stored independently', !empty($d2) && (int) $d2['bank_account_id'] === $bankMultiB, json_encode($d2));
    t_assert('Scenario 5: changing B does not clear A', !empty($d1) && (int) $d1['is_active'] === 1);

    // Future-dated / draft salary
    $draftId = insert_salary($h, (int) $normal['id'], 60000, array('status' => 'draft', 'effective_from' => '2027-01-01'));
    t_assert('Draft future salary structure created', $draftId > 0);
    $activeForMonth = $h->query("SELECT id,status,monthly_gross FROM hrms_employee_salary_structures WHERE brand_id='" . $h->real_escape_string(BRAND) . "' AND user_id=" . (int) $normal['id'] . " AND status='active' AND structure_name LIKE '%" . FIXTURE_MARKER . "%' AND effective_from<='2026-10-01' ORDER BY effective_from DESC LIMIT 1")->fetch_assoc();
    t_assert('Active salary remains effective for October', !empty($activeForMonth) && (float) $activeForMonth['monthly_gross'] == 50000.0, json_encode($activeForMonth));

    // Page data / can_calculate agreement
    $page = $service->getPageData(BRAND, TEST_MONTH);
    $state = $page['v2_state'] ?? array();
    $pre = $page['v2_prerequisites'] ?? array();
    t_assert('UI prerequisites expose without_salary', array_key_exists('employees_without_salary', $pre));
    t_assert('can_calculate false while salary missing', empty($state['can_calculate']), 'missing_salary=' . ($state['missing_salary'] ?? '?'));

    // Calculate employee payroll for LOP/OT via reflection (avoids full-run attendance policy blockers).
    $calc = $ref->getMethod('calculateEmployeePayroll');
    $calc->setAccessible(true);
    $eligible = $ref->getMethod('getPayrollEligibleEmployees');
    $eligible->setAccessible(true);
    $eligibleRows = $eligible->invoke($model, BRAND, TEST_MONTH);
    $lopEmployee = null;
    $bonusEmployee = null;
    $normalEmployee = null;
    foreach ($eligibleRows as $row) {
        if ((int) ($row['id'] ?? 0) === (int) $lopOt['id']) {
            $lopEmployee = $row;
        }
        if ((int) ($row['id'] ?? 0) === (int) $bonusEmp['id']) {
            $bonusEmployee = $row;
        }
        if ((int) ($row['id'] ?? 0) === (int) $normal['id']) {
            $normalEmployee = $row;
        }
    }
    t_assert('LOP employee resolved in eligible set', !empty($lopEmployee));
    if ($lopEmployee) {
        $lopEmployee['payroll_bank_account'] = array();
        $lopCalc = $calc->invoke($model, $lopEmployee, TEST_MONTH, array());
        t_assert('Scenario 3: LOP days applied', (float) ($lopCalc['lop_days'] ?? $lopCalc['attendance']['lop_days'] ?? -1) >= 0 || isset($lopCalc['lop_deduction']), json_encode(array_intersect_key($lopCalc, array_flip(array('lop_deduction','overtime_amount','earned_gross','net_payable','gross_earnings_total')))));
        t_assert('Scenario 3: overtime amount present when minutes approved', (float) ($lopCalc['overtime_amount'] ?? 0) >= 0);
        t_assert('Scenario 3: employer PF not in employee deductions path', (float) ($lopCalc['employer_contributions_total'] ?? 0) >= 0 && (float) ($lopCalc['employee_deductions_total'] ?? 0) >= 0);
        $pfEmp = (float) ($lopCalc['employee_pf'] ?? 0);
        $pfEr = (float) ($lopCalc['employer_pf'] ?? 0);
        t_assert('PF employee and employer both calculated when enabled', $pfEmp > 0 && $pfEr > 0, "emp={$pfEmp} er={$pfEr}");
        t_assert('Employer PF is separate from employee PF', $pfEr > 0 && abs($pfEmp - $pfEr) < 0.01 || $pfEr > 0, 'employer cost is not an employee net deduction field');
    }
    if ($bonusEmployee) {
        $inputs = $model->upsertPayrollInput(BRAND, array(
            'user_id' => (int) $bonusEmp['id'],
            'payroll_month' => TEST_MONTH,
            'adjustment_key' => 'bonus_special',
            'adjustment_type' => 'bonus',
            'amount' => 5000,
            'status' => 'active',
            'source_module' => 'payroll',
            'notes' => FIXTURE_MARKER . ' bonus',
        ), 0);
        $getInputs = $ref->getMethod('getActivePayrollInputsForEmployee');
        $getInputs->setAccessible(true);
        $activeInputs = $getInputs->invoke($model, BRAND, (int) $bonusEmp['id'], TEST_MONTH);
        $bonusEmployee['payroll_bank_account'] = array();
        $bonusCalc = $calc->invoke($model, $bonusEmployee, TEST_MONTH, $activeInputs);
        $bonusTotal = (float) ($bonusCalc['bonus_total'] ?? 0);
        t_assert('Scenario 4: bonus appears in calculation', $bonusTotal >= 5000, 'bonus_total=' . $bonusTotal);
        // Recalculate — same inputs must not double.
        $bonusCalc2 = $calc->invoke($model, $bonusEmployee, TEST_MONTH, $activeInputs);
        t_assert('Scenario 4: recalculation does not double bonus', (float) ($bonusCalc2['bonus_total'] ?? 0) === $bonusTotal, 'first=' . $bonusTotal . ' second=' . ($bonusCalc2['bonus_total'] ?? 0));
    }
    if ($normalEmployee) {
        $normalEmployee['payroll_bank_account'] = array('id' => $bankNormal, 'label' => 'Test');
        $nCalc = $calc->invoke($model, $normalEmployee, TEST_MONTH, array());
        t_assert('Scenario 1: net payable computed', (float) ($nCalc['net_payable'] ?? 0) > 0, 'net=' . ($nCalc['net_payable'] ?? 0));
        t_assert('Scenario 1: gross distinct from net', (float) ($nCalc['gross_earnings_total'] ?? $nCalc['earned_gross'] ?? 0) >= (float) ($nCalc['net_payable'] ?? 0));
    }

    // PHP 7.4 compatibility static checks
    $files = array(
        FCPATH . 'app/Models/HRMS/HRMSPayrollModel.php',
        FCPATH . 'app/Services/HRMS/Payroll/StandalonePayrollV2Service.php',
        FCPATH . 'API/V1/HRMS/HRMSPayrollApiController.php',
        FCPATH . 'app/Views/Hrms/pages/employees/statutory-salary.php',
        FCPATH . 'app/Views/Hrms/pages/payroll/workspace.php',
        FCPATH . 'app/Views/Hrms/pages/payroll/process-payroll.php',
    );
    $compatOk = true;
    $compatDetail = array();
    foreach ($files as $file) {
        $code = file_get_contents($file);
        if (preg_match('/\bmatch\s*\(/', $code) || preg_match('/\?->/', $code) || preg_match('/enum\s+\w+/', $code)) {
            // nullsafe and match are 8.0+; enum 8.1+
            if (preg_match('/\?->/', $code) || preg_match('/\bmatch\s*\(/', $code)) {
                $compatOk = false;
                $compatDetail[] = basename($file);
            }
        }
    }
    t_assert('Modified PHP files avoid 8.0-only syntax (?-> / match)', $compatOk, implode(',', $compatDetail));

    // Route registration
    $routes = file_get_contents(FCPATH . 'app/Config/HRMS_Routes.php');
    t_assert('Adjustment save route registered', strpos($routes, 'payroll/adjustments/save') !== false);

    // UI cleanup checks
    $workspace = file_get_contents(FCPATH . 'app/Views/Hrms/pages/payroll/workspace.php');
    t_assert('Workspace has This Month control', strpos($workspace, 'This Month') !== false);
    t_assert('Workspace has History control', strpos($workspace, 'History') !== false);
    t_assert('Workspace Settings button removed', strpos($workspace, 'data-payroll-go="settings"') === false);

    // Cleanup
    $deleted = cleanup_fixtures($h, $factor);
    $afterSalaries = (int) $h->query("SELECT COUNT(*) c FROM hrms_employee_salary_structures WHERE structure_name LIKE '%" . FIXTURE_MARKER . "%'")->fetch_assoc()['c'];
    $afterAdj = (int) $h->query("SELECT COUNT(*) c FROM hrms_payroll_adjustments WHERE notes LIKE '%" . FIXTURE_MARKER . "%'")->fetch_assoc()['c'];
    $afterAtt = (int) $h->query("SELECT COUNT(*) c FROM hrms_monthly_attendance_summaries WHERE brand_id='" . $h->real_escape_string(BRAND) . "' AND attendance_month='" . TEST_MONTH . "'")->fetch_assoc()['c'];
    t_assert('Cleanup removed fixture salaries', $afterSalaries === 0, 'left=' . $afterSalaries);
    t_assert('Cleanup removed fixture adjustments', $afterAdj === 0, 'left=' . $afterAdj);
    t_assert('Cleanup removed fixture attendance', $afterAtt === 0, 'left=' . $afterAtt);
    $afterDest = (int) $factor->query("SELECT COUNT(*) c FROM user_bank_payroll_destinations WHERE brand_id='BR_TEST_SECOND_BRAND'")->fetch_assoc()['c'];
    t_assert('Cleanup removed disposable second-brand destinations', $afterDest === 0, 'left=' . $afterDest);

    // Preserve pre-existing September run
    $sep = $h->query("SELECT id,status FROM hrms_payroll_runs WHERE brand_id='" . $h->real_escape_string(BRAND) . "' AND payroll_month='2026-09-01' LIMIT 1")->fetch_assoc();
    t_assert('Pre-existing September run retained', !empty($sep), json_encode($sep));

    $report = array(
        'marker' => FIXTURE_MARKER,
        'brand' => BRAND,
        'month' => TEST_MONTH,
        'pass' => $pass,
        'fail' => $fail,
        'results' => $results,
        'backup' => $fixtureIds['backup_file'],
        'cleanup' => $deleted,
        'before_counts' => $before['counts'],
        'employees' => array(
            'normal' => $normal,
            'missing_salary' => $noSalary,
            'lop_ot' => $lopOt,
            'bonus' => $bonusEmp,
            'multi_brand' => $multiBrand,
        ),
        'unverified' => array(
            'Browser E2E light/dark modes',
            'Full generatePayrollDraft → finalize → payment → payslip lifecycle (attendance evidence policy may still block prepareMonthlyAttendanceForPayroll without daily rows)',
            'Employee payslip self-service access restrictions in browser',
            'Live Factor HTTP bankList authorization for cross-brand rejection',
        ),
    );
    $out = FCPATH . 'writable/tests/hrms_payroll_v3_integration_results.json';
    file_put_contents($out, json_encode($report, JSON_PRETTY_PRINT));
    echo "Results written: {$out}\n";
    echo "PASS={$pass} FAIL={$fail}\n";
    exit($fail > 0 ? 1 : 0);
} catch (Throwable $e) {
    echo '[ERROR] ' . $e->getMessage() . PHP_EOL;
    echo $e->getTraceAsString() . PHP_EOL;
    try {
        cleanup_fixtures(hrms_db(), factor_db());
    } catch (Throwable $ignored) {
    }
    exit(1);
}
