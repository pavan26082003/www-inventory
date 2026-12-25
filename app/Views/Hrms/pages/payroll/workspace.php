<?php
/**
 * HRMS Payroll V3 workspace.
 * One month, one stage-driven workflow, one employee register.
 * History is the only secondary panel. PHP 7.4 compatible.
 */
$payrollSection = isset($payrollSection) ? (string) $payrollSection : 'workflow';
if ($payrollSection === 'settings') {
    $payrollSection = 'workflow';
}
if (!in_array($payrollSection, array('workflow', 'history', 'payslips'), true)) {
    $payrollSection = 'workflow';
}
$canViewPayroll = !isset($canViewPayroll) || !empty($canViewPayroll);
$canProcessPayroll = !empty($canProcessPayroll);
if (!$canProcessPayroll && $payrollSection === 'workflow' && $canViewPayroll) {
    $payrollSection = 'history';
}
$selectedMonth = isset($selectedMonth)
    ? (string) $selectedMonth
    : (isset($v2_month) ? (string) $v2_month : date('Y-m-01'));
$monthLabel = isset($v2_month_label) ? (string) $v2_month_label : date('F Y', strtotime($selectedMonth));
$payrollEmbedded = true;
$pvState = is_array($v2_state ?? null) ? $v2_state : array();
$pvStage = (string) ($pvState['stage'] ?? 'not_started');
$pvRun = is_array($v2_run ?? null) ? $v2_run : array();
$pvPre = is_array($v2_prerequisites ?? null) ? $v2_prerequisites : array();
$pvEmployees = is_array($v2_employees ?? null) ? $v2_employees : array();
$pvItems = is_array($v2_items ?? null) ? $v2_items : array();
$pvRecent = is_array($v2_recent_runs ?? null) ? $v2_recent_runs : array();
$pvReadiness = is_array($v2_readiness_summary ?? null) ? $v2_readiness_summary : array();
$scopeCount = count($pvEmployees);
$readyCount = (int) ($pvReadiness['employees_ready'] ?? $pvPre['employees_ready'] ?? 0);
$missingSalaryEmployees = (int) ($pvReadiness['employees_without_salary'] ?? $pvPre['employees_without_salary'] ?? 0);
$missingAttendanceEmployees = (int) ($pvReadiness['employees_without_attendance'] ?? $pvPre['employees_without_attendance_summary'] ?? 0);
$exceptionCount = (int) ($pvReadiness['employees_requiring_attention'] ?? $pvPre['employees_requiring_attention'] ?? 0);
if ($exceptionCount <= 0 && empty($pvReadiness)) {
    $employeesNeedingAttention = array();
    foreach ($pvEmployees as $employee) {
        $status = (string) ($employee['readiness_status'] ?? '');
        if ($status === '' ) {
            $salaryOk = (int) ($employee['salary_structure_id'] ?? 0) > 0 && (float) ($employee['salary_monthly_gross'] ?? 0) > 0;
            $attendanceOk = in_array((string) ($employee['attendance_status'] ?? ''), array('calculated', 'locked'), true)
                && empty($employee['attendance_evidence_missing']);
            if ($salaryOk && $attendanceOk) {
                $readyCount++;
            } else {
                $id = (int) ($employee['employee_id'] ?? 0);
                if ($id > 0) { $employeesNeedingAttention[$id] = true; }
                if (!$salaryOk) { $missingSalaryEmployees++; }
                if (!$attendanceOk) { $missingAttendanceEmployees++; }
            }
        } elseif ($status === 'ready') {
            $readyCount++;
        } else {
            $id = (int) ($employee['employee_id'] ?? 0);
            if ($id > 0) { $employeesNeedingAttention[$id] = true; }
        }
    }
    $exceptionCount = min($scopeCount, count($employeesNeedingAttention));
}
$attendanceCaseCount = (int) ($pvPre['attendance_unresolved_cases'] ?? 0);
$hasCalculated = count($pvItems) > 0;
$netPayable = $hasCalculated ? (float) ($pvRun['net_payable_total'] ?? 0) : null;
$paymentStatus = strtolower((string) ($pvRun['payment_status'] ?? 'pending'));
$primaryLabels = array(
    'calculate' => $hasCalculated ? 'Recalculate Draft' : 'Calculate Payroll',
    'finalize' => 'Review & Finalize',
    'payment' => 'Confirm Payment',
    'generate-payslips' => 'Generate Payslips',
    'release-payslips' => 'Release Payslips',
);
$primaryIcons = array(
    'calculate' => 'calculator',
    'finalize' => 'lock-keyhole',
    'payment' => 'badge-check',
    'generate-payslips' => 'file-plus-2',
    'release-payslips' => 'send',
);
$primaryKey = (string) ($pvState['primary'] ?? 'calculate');
if (!isset($primaryLabels[$primaryKey])) {
    $primaryKey = 'calculate';
}
$primaryCanMap = array(
    'calculate' => !empty($pvState['can_calculate']),
    'finalize' => !empty($pvState['can_finalize']),
    'payment' => !empty($pvState['can_pay']),
    'generate-payslips' => !empty($pvState['can_generate_payslips']),
    'release-payslips' => !empty($pvState['can_release_payslips']),
);
$primaryIsPayslip = in_array($primaryKey, array('generate-payslips', 'release-payslips'), true);
$primaryLabel = $primaryIsPayslip ? 'Manage Payslips' : $primaryLabels[$primaryKey];
$primaryIcon = $primaryIsPayslip ? 'file-text' : $primaryIcons[$primaryKey];
$primaryCan = $primaryIsPayslip ? true : !empty($primaryCanMap[$primaryKey]);
$primaryHint = (string) ($pvState['hint'] ?? ($primaryCan ? $primaryLabel : 'Complete salary and attendance readiness first.'));
$adjustOpen = !$hasCalculated || $pvStage === 'calculated';
$esc = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$money = static function ($value): string {
    return '₹' . number_format((float) $value, 2);
};
$historyCount = count($pvRecent);
$historyUnpaid = 0;
$historyEmployees = 0;
$latestRun = isset($pvRecent[0]) && is_array($pvRecent[0]) ? $pvRecent[0] : array();
foreach ($pvRecent as $historyRun) {
    if (!is_array($historyRun)) {
        continue;
    }
    $historyPay = strtolower((string) ($historyRun['payment_status'] ?? 'pending'));
    if (!in_array($historyPay, array('paid', 'confirmed'), true)) {
        $historyUnpaid++;
    }
    $historyEmployees += (int) ($historyRun['total_employees'] ?? $historyRun['employee_count'] ?? $historyRun['item_count'] ?? 0);
}
$latestMonthLabel = !empty($latestRun['payroll_month']) ? date('F Y', strtotime((string) $latestRun['payroll_month'])) : 'No runs yet';
$latestNet = array_key_exists('net_payable_total', $latestRun) ? (float) $latestRun['net_payable_total'] : null;
$latestMonthValue = !empty($latestRun['payroll_month']) ? substr((string) $latestRun['payroll_month'], 0, 7) : '';
?>
<section class="erp-page pay-v3" data-payroll-workspace data-payroll-section="<?= $esc($payrollSection); ?>" data-active-section="<?= $esc($payrollSection); ?>">
    <style>
        .pay-v3{display:grid;gap:14px;width:100%;min-width:0;font-family:"Outfit",var(--ems-font,system-ui);color:var(--ems-text)}
        .pay-v3 *{box-sizing:border-box}
        .pay-v3-hero,.pay-v3-metric,.pay-v3-tabs,.pay-v3-panel,.pay-v3 .pv2-panel{background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px}
        .pay-v3-hero{min-height:106px;padding:20px 22px;display:flex;align-items:center;justify-content:space-between;gap:18px}
        .pay-v3-hero-copy{display:flex;align-items:center;gap:14px;min-width:0}
        .pay-v3-hero-icon{width:54px;height:54px;border-radius:10px;display:grid;place-items:center;background:var(--ems-primary-soft);color:var(--ems-primary);flex:none}
        .pay-v3-hero-icon svg{width:26px;height:26px}
        .pay-v3-kicker{display:block;margin-bottom:4px;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ems-muted)}
        .pay-v3-hero h1{margin:0;font-size:24px;line-height:1.1;color:var(--ems-text-deep)}
        .pay-v3-hero p{margin:6px 0 0;color:var(--ems-muted);font-size:12.5px}
        .pay-v3-hero-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
        .pay-v3-month{display:inline-flex;align-items:center;gap:7px;min-height:39px;padding:0 13px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface);color:var(--ems-text)}
        .pay-v3-month input{border:0;background:transparent;color:inherit;font:inherit;font-size:12px;font-weight:650}
        .pay-v3-btn{min-height:39px;padding:0 13px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface);color:var(--ems-text);font:inherit;font-size:12px;font-weight:650;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer}
        .pay-v3-btn:hover{border-color:var(--ems-primary);color:var(--ems-primary)}
        .pay-v3 .pay-v3-btn.primary,.pay-v3 .pv2-btn.primary,.pay-v3 .pv2-btn.pv2-draft{background:var(--ems-primary);border-color:var(--ems-primary);color:#fff}
        .pay-v3 .pay-v3-btn:disabled{opacity:.55;cursor:not-allowed}
        .pay-v3 .pay-v3-btn svg,.pay-v3 .pv2-btn svg{width:15px;height:15px}
        .pay-v3-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        .pay-v3-metric{height:83px;padding:14px 16px;display:grid;grid-template-columns:46px minmax(0,1fr) 34px;gap:12px;align-items:center;overflow:hidden}
        .pay-v3-metric-icon{width:42px;height:42px;border-radius:10px;display:grid;place-items:center}
        .pay-v3-metric-icon svg{width:20px;height:20px}
        .pay-v3-metric-icon.purple,.pay-v3-shortcut-icon.purple{background:var(--ems-primary-soft);color:var(--ems-primary)}
        .pay-v3-metric-icon.green,.pay-v3-shortcut-icon.green{background:var(--ems-green-soft);color:var(--ems-green)}
        .pay-v3-metric-icon.amber,.pay-v3-shortcut-icon.amber{background:var(--ems-orange-soft);color:var(--ems-orange)}
        .pay-v3-metric-icon.blue,.pay-v3-shortcut-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
        .pay-v3-metric-copy{min-width:0}
        .pay-v3-metric-copy>span{display:block;color:var(--ems-muted);font-size:11px}
        .pay-v3-metric-copy strong{display:block;font-size:24px;line-height:1;margin-top:3px;color:var(--ems-text-deep)}
        .pay-v3-metric-copy small{display:block;color:var(--ems-muted);font-size:9.5px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pay-v3-metric>.pay-v3-bars{height:38px;width:34px;display:flex;align-items:flex-end;justify-content:flex-end;gap:3px;overflow:hidden}
        .pay-v3-metric>.pay-v3-bars>span{display:block;width:5px;flex:0 0 5px;border-radius:4px;background:currentColor}
        .pay-v3-metric>.pay-v3-bars>span:nth-child(1){height:12px}
        .pay-v3-metric>.pay-v3-bars>span:nth-child(2){height:20px}
        .pay-v3-metric>.pay-v3-bars>span:nth-child(3){height:28px}
        .pay-v3-metric>.pay-v3-bars>span:nth-child(4){height:36px}
        .pay-v3-metric>.pay-v3-bars>span:nth-child(5){height:25px}
        .pay-v3-bars.purple{color:var(--ems-primary)}.pay-v3-bars.green{color:var(--ems-green)}.pay-v3-bars.amber{color:var(--ems-orange)}.pay-v3-bars.blue{color:var(--ems-blue)}
        .pay-v3-shortcuts{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
        .pay-v3-shortcuts button{min-height:68px;padding:12px 14px;display:grid;grid-template-columns:38px minmax(0,1fr) 16px;align-items:center;gap:10px;text-align:left;color:var(--ems-text);font:inherit;cursor:pointer;background:var(--ems-surface);border:1px solid var(--ems-border);border-radius:8px}
        .pay-v3-shortcuts button:hover{border-color:var(--ems-primary)}
        .pay-v3-shortcuts button:disabled{opacity:.55;cursor:not-allowed}
        .pay-v3-shortcut-icon{width:36px;height:36px;border-radius:10px;display:grid;place-items:center}
        .pay-v3-shortcut-icon svg,.pay-v3-shortcuts>button>svg{width:16px;height:16px}
        .pay-v3-shortcuts>button>svg{width:14px;height:14px;color:var(--ems-muted)}
        .pay-v3-shortcuts strong{display:block;font-size:11.5px;color:var(--ems-text-deep)}
        .pay-v3-shortcuts small{display:block;margin-top:3px;color:var(--ems-muted);font-size:9.8px;line-height:1.35}
        .pay-v3-tabs{min-height:49px;padding:5px 7px;display:flex;align-items:center;gap:5px}
        .pay-v3-tabs button{height:38px;border:0;border-radius:7px;padding:0 15px;background:transparent;color:var(--ems-muted);font:inherit;font-size:12px;font-weight:650;display:flex;align-items:center;gap:7px;cursor:pointer}
        .pay-v3-tabs button svg{width:16px;height:16px}
        .pay-v3-tabs button.is-active{background:#23276b;color:#fff}
        .pay-v3-panel{display:none;overflow:hidden}
        .pay-v3-panel.is-active{display:block}
        .pay-v3-panel[data-payroll-panel="workflow"],.pay-v3-panel[data-payroll-panel="payslips"]{border:0;background:transparent;overflow:visible;display:none}
        .pay-v3-panel[data-payroll-panel="workflow"].is-active,.pay-v3-panel[data-payroll-panel="payslips"].is-active{display:grid;gap:14px}
        .pay-v3-panel-head{min-height:76px;padding:15px 18px;border-bottom:1px solid var(--ems-border);display:flex;align-items:center;justify-content:space-between;gap:15px}
        .pay-v3-panel-head h2{margin:0;font-size:20px;color:var(--ems-text-deep)}
        .pay-v3-panel-head p{margin:5px 0 0;color:var(--ems-muted);font-size:11.5px}
        .pay-v3-count{display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;font-size:10.5px;font-weight:700;background:var(--ems-green-soft);color:var(--ems-green)}
        .pay-v3-table-wrap{overflow:auto}
        .pay-v3-table{width:100%;border-collapse:collapse;min-width:760px}
        .pay-v3-table th,.pay-v3-table td{padding:11px 14px;border-bottom:1px solid var(--ems-border);text-align:left;vertical-align:middle;font-size:11.5px}
        .pay-v3-table th{background:var(--ems-surface-soft);color:var(--ems-muted);font-size:10px;text-transform:uppercase;letter-spacing:.03em}
        .pay-v3-table tbody tr:hover{background:var(--ems-primary-soft)}
        .pay-v3-empty{padding:28px;text-align:center;color:var(--ems-muted);font-size:11.5px}
        .pay-v3-pill{display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;font-size:10.5px;font-weight:700;background:var(--ems-surface-soft);color:var(--ems-muted)}
        .pay-v3-pill.ok{background:var(--ems-green-soft);color:var(--ems-green)}
        .pay-v3 .pv2{max-width:none;margin:0;gap:14px;padding:0;font-family:inherit}
        .pay-v3 .pv2.is-embedded{display:flex;flex-direction:column}
        .pay-v3 .pv2.is-embedded .pv2-grid{order:1}
        .pay-v3 .pv2.is-embedded [data-pv2-adjustments]{order:2}
        .pay-v3 .pv2.is-embedded .pv2-exit-section{order:3}
        .pay-v3 .pv2.is-embedded .pv2-panel{overflow:hidden}
        .pay-v3 .pv2.is-embedded .pv2-panel-head{min-height:76px;padding:15px 18px;align-items:center}
        .pay-v3 .pv2.is-embedded .pv2-panel-head h2{font-size:20px;font-weight:650}
        .pay-v3 .pv2.is-embedded .pv2-panel-head p{font-size:11.5px;max-width:760px}
        .pay-v3 .pv2.is-embedded .pv2-panel-head a{color:var(--ems-primary);font-weight:650;text-decoration:none}
        .pay-v3 .pv2.is-embedded .pay-v3-count{display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;font-size:10.5px;font-weight:700;background:var(--ems-green-soft);color:var(--ems-green);white-space:nowrap}
        .pay-v3 .pv2.is-embedded .pv2-toolbar{display:grid;grid-template-columns:minmax(240px,1fr) 160px 170px auto;gap:8px;align-items:center;padding:10px 16px}
        .pay-v3 .pv2.is-embedded .pv2-toolbar .pv2-select,.pay-v3 .pv2.is-embedded .pv2-toolbar .pv2-btn{width:100%}
        .pay-v3 .pv2.is-embedded .pv2-toolbar .pv2-btn{width:auto}
        .pay-v3 .pv2-table th{font-size:10px;text-transform:uppercase;letter-spacing:.03em;background:var(--ems-surface-soft)}
        .pay-v3 .pv2-table td{font-size:11.5px}
        .pay-v3 .pv2-table tbody tr:hover{background:var(--ems-primary-soft)}
        .pay-v3 .pv2-btn{min-height:39px;border-radius:8px;font-size:12px;font-weight:650}
        .pay-v3 [data-pv2-adjust-form]{display:grid;grid-template-columns:minmax(180px,1.3fr) repeat(3,minmax(110px,.8fr)) minmax(160px,1fr) auto;gap:12px;align-items:end;padding:16px}
        .pay-v3 [data-pv2-adjust-form] .pv2-field{min-width:0!important;flex:none!important}
        .pay-v3 .pv2-field label{font-size:10.5px;font-weight:700;color:var(--ems-text)}
        .pay-v3 .pv2-control{height:39px;border-radius:8px;border:1px solid var(--ems-border);font-size:11.5px}
        .pay-v3[data-active-section="history"] .pay-v3-month{display:none}
        .pay-v3-toolbar{display:grid;grid-template-columns:minmax(240px,1fr) 160px 170px auto;gap:8px;align-items:center;padding:10px 16px;border-bottom:1px solid var(--ems-border)}
        .pay-v3-search{position:relative;display:block;min-width:0}
        .pay-v3-search svg{position:absolute;left:12px;top:12px;width:15px;height:15px;color:var(--ems-muted)}
        .pay-v3-search input,.pay-v3-toolbar select{width:100%;height:39px;border:1px solid var(--ems-border);border-radius:8px;background:var(--ems-surface);color:var(--ems-text);font:inherit;font-size:11.5px}
        .pay-v3-search input{padding:0 11px 0 35px}
        .pay-v3-toolbar select{padding:0 11px}
        .pay-v3-btn:focus-visible,.pay-v3-tabs button:focus-visible,.pay-v3-shortcuts button:focus-visible{outline:2px solid var(--ems-primary);outline-offset:2px}
        @media (max-width:1100px){.pay-v3-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pay-v3-shortcuts{grid-template-columns:1fr}.pay-v3 [data-pv2-adjust-form]{grid-template-columns:1fr 1fr}.pay-v3 .pv2.is-embedded .pv2-toolbar,.pay-v3-toolbar{grid-template-columns:minmax(200px,1fr) 1fr auto}}
        @media (max-width:700px){.pay-v3-hero{align-items:flex-start;flex-direction:column}.pay-v3-summary,.pay-v3 [data-pv2-adjust-form]{grid-template-columns:1fr}.pay-v3-tabs{overflow:auto}.pay-v3 .pv2.is-embedded .pv2-toolbar,.pay-v3-toolbar{grid-template-columns:1fr}}
    </style>

    <header class="pay-v3-hero">
        <div class="pay-v3-hero-copy">
            <span class="pay-v3-hero-icon"><i data-lucide="wallet-cards"></i></span>
            <div>
                <span class="pay-v3-kicker">HRMS / Payroll</span>
                <h1>Payroll</h1>
                <p>Prepare employees, calculate the month, review, confirm payment and release payslips from one register.</p>
            </div>
        </div>
        <div class="pay-v3-hero-actions">
            <label class="pay-v3-month"><i data-lucide="calendar-days"></i><input type="month" data-payroll-workspace-month value="<?= $esc(substr($selectedMonth, 0, 7)); ?>" max="<?= $esc(date('Y-m')); ?>" aria-label="Payroll period"></label>
            <button type="button" class="pay-v3-btn" data-payroll-reload><i data-lucide="refresh-cw"></i> Reload</button>
            <?php if ($canProcessPayroll && $payrollSection === 'workflow' && $primaryIsPayslip): ?>
                <button type="button" class="pay-v3-btn primary" data-payroll-go="payslips"><i data-lucide="file-text"></i> Manage Payslips</button>
            <?php elseif ($canProcessPayroll && $payrollSection === 'workflow'): ?>
                <button type="button" class="pay-v3-btn primary" data-payroll-primary="<?= $esc($primaryKey); ?>" title="<?= $esc($primaryHint); ?>" <?= $primaryCan ? '' : 'disabled'; ?>><i data-lucide="<?= $esc($primaryIcon); ?>"></i> <?= $esc($primaryLabel); ?></button>
            <?php elseif ($payrollSection === 'payslips'): ?>
                <button type="button" class="pay-v3-btn primary" data-payroll-go="workflow"><i data-lucide="list-checks"></i> This Month</button>
            <?php elseif ($canProcessPayroll && $payrollSection === 'history'): ?>
                <button type="button" class="pay-v3-btn primary" data-payroll-go="workflow"><i data-lucide="list-checks"></i> This Month</button>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($canProcessPayroll && $payrollSection === 'workflow'): ?>
    <div class="pay-v3-summary" aria-label="Selected period summary">
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon purple"><i data-lucide="users"></i></span><div class="pay-v3-metric-copy"><span>Employees in scope</span><strong><?= number_format($scopeCount); ?></strong><small><?= $esc($monthLabel); ?></small></div><span class="pay-v3-bars purple" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon green"><i data-lucide="badge-check"></i></span><div class="pay-v3-metric-copy"><span>Payroll-ready</span><strong><?= number_format($readyCount); ?></strong><small>Salary and attendance ready</small></div><span class="pay-v3-bars green" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon amber"><i data-lucide="triangle-alert"></i></span><div class="pay-v3-metric-copy"><span>Needs attention</span><strong><?= number_format($exceptionCount); ?></strong><small><?= $exceptionCount ? number_format($missingSalaryEmployees) . ' salary · ' . number_format($missingAttendanceEmployees) . ' attendance' : 'No setup issues'; ?></small></div><span class="pay-v3-bars amber" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon blue"><i data-lucide="indian-rupee"></i></span><div class="pay-v3-metric-copy"><span><?= in_array($paymentStatus, array('paid', 'confirmed'), true) ? 'Payment recorded' : 'Net payable'; ?></span><strong><?= $hasCalculated ? $money($netPayable) : '—'; ?></strong><small><?= !$hasCalculated ? 'Not calculated yet' : (in_array($paymentStatus, array('paid', 'confirmed'), true) ? 'Recorded in HRMS' : 'Awaiting confirmation'); ?></small></div><span class="pay-v3-bars blue" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
    </div>
    <div class="pay-v3-shortcuts" aria-label="Payroll shortcuts">
        <button type="button" data-pay-jump="[data-pay-register]"><span class="pay-v3-shortcut-icon purple"><i data-lucide="users"></i></span><span><strong>Prepare Employees</strong><small>Open missing salary and attendance from the register.</small></span><i data-lucide="chevron-right"></i></button>
        <button type="button" data-pay-jump="<?= $adjustOpen ? '[data-pv2-adjustments]' : '[data-pay-register]'; ?>"><span class="pay-v3-shortcut-icon amber"><i data-lucide="sliders-horizontal"></i></span><span><strong>Monthly Adjustments</strong><small><?= $adjustOpen ? 'Add a one-time bonus, recovery, or reimbursement.' : 'Adjustments lock after the draft is finalized.'; ?></small></span><i data-lucide="chevron-right"></i></button>
        <button type="button" data-payroll-go="payslips"><span class="pay-v3-shortcut-icon blue"><i data-lucide="file-text"></i></span><span><strong>Manage Payslips</strong><small>Choose a template, preview, generate and release payslips.</small></span><i data-lucide="chevron-right"></i></button>
    </div>
    <?php elseif ($canViewPayroll && $payrollSection === 'history'): ?>
    <div class="pay-v3-summary" aria-label="Payroll history summary">
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon purple"><i data-lucide="history"></i></span><div class="pay-v3-metric-copy"><span>Payroll runs</span><strong><?= number_format($historyCount); ?></strong><small>Saved company runs</small></div><span class="pay-v3-bars purple" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon green"><i data-lucide="calendar-days"></i></span><div class="pay-v3-metric-copy"><span>Latest period</span><strong style="font-size:18px"><?= $esc($latestMonthLabel); ?></strong><small><?= $historyCount ? 'Most recent saved run' : 'Nothing saved yet'; ?></small></div><span class="pay-v3-bars green" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon amber"><i data-lucide="badge-check"></i></span><div class="pay-v3-metric-copy"><span>Awaiting payment</span><strong><?= number_format($historyUnpaid); ?></strong><small><?= number_format($historyEmployees); ?> employees across runs</small></div><span class="pay-v3-bars amber" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon blue"><i data-lucide="indian-rupee"></i></span><div class="pay-v3-metric-copy"><span>Latest net</span><strong><?= $latestNet === null ? '—' : $money($latestNet); ?></strong><small><?= $esc($latestMonthLabel); ?></small></div><span class="pay-v3-bars blue" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
    </div>
    <div class="pay-v3-shortcuts" aria-label="Payroll history shortcuts">
        <button type="button" data-payroll-open-month="<?= $esc($latestMonthValue); ?>" <?= $latestMonthValue === '' ? 'disabled' : ''; ?>><span class="pay-v3-shortcut-icon purple"><i data-lucide="folder-open"></i></span><span><strong>Open Latest Run</strong><small><?= $latestMonthValue === '' ? 'No saved run to open.' : 'Continue ' . $esc($latestMonthLabel) . ' in This Month.'; ?></small></span><i data-lucide="chevron-right"></i></button>
        <button type="button" data-history-preset="unpaid"><span class="pay-v3-shortcut-icon amber"><i data-lucide="badge-check"></i></span><span><strong>Awaiting Payment</strong><small>Show runs that are not marked paid.</small></span><i data-lucide="chevron-right"></i></button>
        <button type="button" data-history-preset="all"><span class="pay-v3-shortcut-icon blue"><i data-lucide="list"></i></span><span><strong>All Runs</strong><small>Clear the history search and filters.</small></span><i data-lucide="chevron-right"></i></button>
    </div>
    <?php elseif ($payrollSection === 'payslips' && ($canViewPayroll || $canProcessPayroll)): ?>
    <?php
    $slipPage = is_array($payslipPage ?? null) ? $payslipPage : array();
    $slipCounts = is_array($slipPage['counts'] ?? null) ? $slipPage['counts'] : array();
    $slipEmployees = (int) ($slipCounts['employees'] ?? 0);
    $slipGenerated = (int) ($slipCounts['generated'] ?? 0);
    $slipReleased = (int) ($slipCounts['released'] ?? 0);
    $slipPending = (int) ($slipCounts['pending'] ?? 0);
    $slipCanGenerate = !empty($slipPage['can_generate']) && $canProcessPayroll;
    ?>
    <div class="pay-v3-summary" aria-label="Payslip summary">
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon purple"><i data-lucide="users"></i></span><div class="pay-v3-metric-copy"><span>Employees in run</span><strong><?= number_format($slipEmployees); ?></strong><small><?= $esc($monthLabel); ?></small></div><span class="pay-v3-bars purple" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon green"><i data-lucide="file-check-2"></i></span><div class="pay-v3-metric-copy"><span>Payslips generated</span><strong><?= number_format($slipGenerated); ?></strong><small>Saved documents</small></div><span class="pay-v3-bars green" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon blue"><i data-lucide="send"></i></span><div class="pay-v3-metric-copy"><span>Payslips released</span><strong><?= number_format($slipReleased); ?></strong><small>Visible to employees</small></div><span class="pay-v3-bars blue" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
        <article class="pay-v3-metric"><span class="pay-v3-metric-icon amber"><i data-lucide="triangle-alert"></i></span><div class="pay-v3-metric-copy"><span>Pending / failed</span><strong><?= number_format($slipPending); ?></strong><small><?= $slipPending ? 'Still to generate' : 'Nothing waiting'; ?></small></div><span class="pay-v3-bars amber" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></span></article>
    </div>
    <div class="pay-v3-shortcuts" aria-label="Payslip shortcuts">
        <button type="button" data-payslip-show="templates"><span class="pay-v3-shortcut-icon purple"><i data-lucide="layout-template"></i></span><span><strong>Templates</strong><small>Open the template page and choose a layout.</small></span><i data-lucide="chevron-right"></i></button>
        <button type="button" data-payslip-generate-all <?= $slipCanGenerate ? '' : 'disabled'; ?>><span class="pay-v3-shortcut-icon green"><i data-lucide="file-plus-2"></i></span><span><strong>Generate Payslips</strong><small><?= $slipCanGenerate ? 'Create slips that are not generated yet.' : 'Available after the payroll is finalized.'; ?></small></span><i data-lucide="chevron-right"></i></button>
        <button type="button" data-payslip-replace-all <?= $slipCanGenerate ? '' : 'disabled'; ?>><span class="pay-v3-shortcut-icon amber"><i data-lucide="refresh-cw"></i></span><span><strong>Replace Payslips</strong><small>Rewrite generated slips. Released slips stay as they are.</small></span><i data-lucide="chevron-right"></i></button>
    </div>
    <?php endif; ?>

    <nav class="pay-v3-tabs" aria-label="Payroll sections">
        <?php if ($canProcessPayroll): ?>
            <button type="button" data-payroll-go="workflow" class="<?= $payrollSection === 'workflow' ? 'is-active' : ''; ?>"><i data-lucide="list-checks"></i> This Month</button>
        <?php endif; ?>
        <?php if ($canViewPayroll || $canProcessPayroll): ?>
            <button type="button" data-payroll-go="payslips" class="<?= $payrollSection === 'payslips' ? 'is-active' : ''; ?>"><i data-lucide="file-text"></i> Payslips</button>
        <?php endif; ?>
        <?php if ($canViewPayroll): ?>
            <button type="button" data-payroll-go="history" class="<?= $payrollSection === 'history' ? 'is-active' : ''; ?>"><i data-lucide="history"></i> History</button>
        <?php endif; ?>
    </nav>

    <?php if ($canProcessPayroll && $payrollSection === 'workflow'): ?>
        <section class="pay-v3-panel is-active" data-payroll-panel="workflow">
            <?php include __DIR__ . '/process-payroll.php'; ?>
        </section>
    <?php endif; ?>

    <?php if (($canViewPayroll || $canProcessPayroll) && $payrollSection === 'payslips'): ?>
        <section class="pay-v3-panel is-active" data-payroll-panel="payslips">
            <?php include __DIR__ . '/payslips.php'; ?>
        </section>
    <?php endif; ?>

    <?php if ($canViewPayroll && $payrollSection === 'history'): ?>
        <section class="pay-v3-panel is-active" data-payroll-panel="history">
            <div class="pay-v3-panel-head">
                <div>
                    <h2>Payroll History</h2>
                    <p>Saved runs for this company. Open a month to continue it in This Month without changing locked records.</p>
                </div>
                <span class="pay-v3-count"><?= number_format($historyCount); ?> runs</span>
            </div>
            <div class="pay-v3-toolbar">
                <label class="pay-v3-search"><i data-lucide="search"></i><input type="search" data-history-search placeholder="Search period or status..." aria-label="Search payroll history"></label>
                <select data-history-status aria-label="Run status"><option value="">All statuses</option><option value="calculated">Calculated</option><option value="locked">Finalized</option><option value="paid">Paid</option><option value="released">Released</option></select>
                <select data-history-payment aria-label="Payment status"><option value="">All payments</option><option value="pending">Pending</option><option value="paid">Paid</option><option value="unpaid">Not paid</option></select>
                <button type="button" class="pay-v3-btn" data-history-preset="all">Clear</button>
            </div>
            <?php if (!$pvRecent): ?>
                <div class="pay-v3-empty">No payroll runs found for this company yet.</div>
            <?php else: ?>
                <div class="pay-v3-table-wrap">
                    <table class="pay-v3-table">
                        <thead><tr><th>Period</th><th>Status</th><th>Payment</th><th>Employees</th><th>Net</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($pvRecent as $run): ?>
                            <?php
                            if (!is_array($run)) {
                                continue;
                            }
                            $runMonth = (string) ($run['payroll_month'] ?? '');
                            $runStatus = strtolower((string) ($run['status'] ?? ''));
                            $runPayment = strtolower((string) ($run['payment_status'] ?? 'pending'));
                            $runNet = isset($run['net_payable_total']) ? (float) $run['net_payable_total'] : null;
                            $runLabel = $runMonth !== '' ? date('F Y', strtotime($runMonth)) : '—';
                            ?>
                            <tr data-history-row data-search="<?= $esc(strtolower($runLabel . ' ' . $runStatus . ' ' . $runPayment)); ?>" data-status="<?= $esc($runStatus); ?>" data-payment="<?= $esc($runPayment); ?>">
                                <td><strong><?= $esc($runLabel); ?></strong></td>
                                <td><span class="pay-v3-pill"><?= $esc(ucwords(str_replace('_', ' ', $runStatus))); ?></span></td>
                                <td><span class="pay-v3-pill<?= $runPayment === 'paid' ? ' ok' : ''; ?>"><?= $esc(ucwords(str_replace('_', ' ', $runPayment))); ?></span></td>
                                <td><?= number_format((int) ($run['total_employees'] ?? $run['employee_count'] ?? $run['item_count'] ?? 0)); ?></td>
                                <td><?= $runNet === null ? '—' : $money($runNet); ?></td>
                                <td>
                                    <button type="button" class="pay-v3-btn" data-payroll-open-month="<?= $esc(substr($runMonth, 0, 7)); ?>">Open</button>
                                    <button type="button" class="pay-v3-btn" data-payroll-open-payslips="<?= $esc(substr($runMonth, 0, 7)); ?>" data-payroll-run="<?= (int) ($run['id'] ?? 0); ?>">View Payslips</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="pay-v3-empty" data-history-empty hidden>No payroll runs match this search.</div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <script>
    (function () {
        var root = document.querySelector('[data-payroll-workspace]');
        if (!root || root.getAttribute('data-payroll-bound') === '1') return;
        root.setAttribute('data-payroll-bound', '1');
        function icons() { if (window.lucide && window.lucide.createIcons) window.lucide.createIcons(); }
        function filterHistory() {
            var searchBox = root.querySelector('[data-history-search]');
            var statusBox = root.querySelector('[data-history-status]');
            var paymentBox = root.querySelector('[data-history-payment]');
            var query = searchBox && searchBox.value ? searchBox.value.trim().toLowerCase() : '';
            var status = statusBox ? statusBox.value : '';
            var payment = paymentBox ? paymentBox.value : '';
            var shown = 0;
            root.querySelectorAll('[data-history-row]').forEach(function (row) {
                var rowPay = row.getAttribute('data-payment') || '';
                var paymentOk = !payment || rowPay === payment || (payment === 'unpaid' && rowPay !== 'paid' && rowPay !== 'confirmed');
                var ok = (!query || (row.getAttribute('data-search') || '').indexOf(query) !== -1)
                    && (!status || row.getAttribute('data-status') === status)
                    && paymentOk;
                row.hidden = !ok;
                if (ok) shown++;
            });
            var empty = root.querySelector('[data-history-empty]');
            if (empty) empty.hidden = shown > 0;
        }
        function monthValue() {
            var input = root.querySelector('[data-payroll-workspace-month]');
            return input && input.value ? input.value + '-01' : '';
        }
        function remember(section) {
            var url = new URL(window.location.href);
            url.searchParams.set('payroll_section', section);
            if (monthValue()) url.searchParams.set('month', monthValue());
            url.hash = 'payroll';
            history.replaceState(null, '', url.pathname + url.search + url.hash);
        }
        function runScripts(container) {
            Array.prototype.forEach.call(container.querySelectorAll('script'), function (old) {
                var neo = document.createElement('script');
                Array.prototype.forEach.call(old.attributes, function (attr) { neo.setAttribute(attr.name, attr.value); });
                if (!old.src) neo.textContent = old.textContent;
                old.replaceWith(neo);
            });
        }
        function show(section) {
            if (section !== root.getAttribute('data-payroll-section')) {
                remember(section);
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                    window.HRMS_ADMIN.renderCurrentRoute();
                } else {
                    window.location.reload();
                }
                return;
            }
            root.querySelectorAll('[data-payroll-go]').forEach(function (button) {
                button.classList.toggle('is-active', button.getAttribute('data-payroll-go') === section);
            });
            root.querySelectorAll('[data-payroll-panel]').forEach(function (panel) {
                panel.classList.toggle('is-active', panel.getAttribute('data-payroll-panel') === section);
            });
            root.setAttribute('data-active-section', section);
            remember(section);
            icons();
        }
        window.HRMSPayroll = { show: show };
        root.addEventListener('click', function (event) {
            var go = event.target.closest('[data-payroll-go]');
            if (go && root.contains(go)) {
                event.preventDefault();
                show(go.getAttribute('data-payroll-go') || 'workflow');
                return;
            }
            var reload = event.target.closest('[data-payroll-reload]');
            if (reload && root.contains(reload)) {
                event.preventDefault();
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') window.HRMS_ADMIN.renderCurrentRoute();
                else window.location.reload();
                return;
            }
            var primary = event.target.closest('[data-payroll-primary]');
            if (primary && root.contains(primary)) {
                event.preventDefault();
                if (primary.disabled) return;
                var actionKey = primary.getAttribute('data-payroll-primary') || '';
                var actionButton = root.querySelector('[data-pv2-action="' + actionKey + '"]');
                if (actionButton && !actionButton.disabled) actionButton.click();
                return;
            }
            var jump = event.target.closest('[data-pay-jump]');
            if (jump && root.contains(jump)) {
                event.preventDefault();
                var target = root.querySelector(jump.getAttribute('data-pay-jump') || '');
                if (target && target.scrollIntoView) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            var preset = event.target.closest('[data-history-preset]');
            if (preset && root.contains(preset)) {
                event.preventDefault();
                var mode = preset.getAttribute('data-history-preset') || 'all';
                var searchBox = root.querySelector('[data-history-search]');
                var statusBox = root.querySelector('[data-history-status]');
                var paymentBox = root.querySelector('[data-history-payment]');
                if (searchBox) searchBox.value = '';
                if (statusBox) statusBox.value = '';
                if (paymentBox) paymentBox.value = mode === 'unpaid' ? 'unpaid' : '';
                filterHistory();
                var historyPanel = root.querySelector('[data-payroll-panel="history"]');
                if (historyPanel && historyPanel.scrollIntoView) historyPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            var openPayslips = event.target.closest('[data-payroll-open-payslips]');
            if (openPayslips && root.contains(openPayslips)) {
                event.preventDefault();
                var slipMonth = openPayslips.getAttribute('data-payroll-open-payslips') || '';
                if (!/^\d{4}-\d{2}$/.test(slipMonth)) return;
                var slipUrl = new URL(window.location.href);
                slipUrl.searchParams.set('month', slipMonth + '-01');
                slipUrl.searchParams.set('payroll_section', 'payslips');
                var slipRun = openPayslips.getAttribute('data-payroll-run') || '';
                if (/^\d+$/.test(slipRun) && slipRun !== '0') slipUrl.searchParams.set('run_id', slipRun);
                slipUrl.hash = 'payroll';
                history.replaceState(null, '', slipUrl.pathname + slipUrl.search + slipUrl.hash);
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') window.HRMS_ADMIN.renderCurrentRoute();
                return;
            }
            var openMonth = event.target.closest('[data-payroll-open-month]');
            if (!openMonth || !root.contains(openMonth)) return;
            event.preventDefault();
            var value = openMonth.getAttribute('data-payroll-open-month') || '';
            if (!/^\d{4}-\d{2}$/.test(value)) return;
            var url = new URL(window.location.href);
            url.searchParams.set('month', value + '-01');
            url.searchParams.set('payroll_section', 'workflow');
            url.hash = 'payroll';
            history.replaceState(null, '', url.pathname + url.search + url.hash);
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') window.HRMS_ADMIN.renderCurrentRoute();
        });
        var month = root.querySelector('[data-payroll-workspace-month]');
        root.querySelectorAll('[data-history-search],[data-history-status],[data-history-payment]').forEach(function (control) {
            control.addEventListener(control.getAttribute('data-history-search') !== null ? 'input' : 'change', filterHistory);
        });
        if (month) month.addEventListener('change', function () {
            if (!this.value) return;
            var url = new URL(window.location.href);
            url.searchParams.set('month', this.value + '-01');
            url.searchParams.delete('run_id');
            url.hash = 'payroll';
            history.replaceState(null, '', url.pathname + url.search + url.hash);
            if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') window.HRMS_ADMIN.renderCurrentRoute();
        });
        if (root.getAttribute('data-payroll-section') && root.getAttribute('data-payroll-section') !== 'workflow') {
            show(root.getAttribute('data-payroll-section'));
        }
        icons();
    })();
    </script>
</section>
