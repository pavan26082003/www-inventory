<?php
/** Process Payroll — canonical standalone workspace. PHP 7.4, theme-token UI. */
$pvMonth = (string) ($v2_month ?? date('Y-m-01'));
$pvLabelMonth = (string) ($v2_month_label ?? date('F Y'));
$pvRun = is_array($v2_run ?? null) ? $v2_run : [];
$pvItems = is_array($v2_items ?? null) ? $v2_items : [];
$pvEmployees = is_array($v2_employees ?? null) ? $v2_employees : [];
$pvExcluded = is_array($v2_exit_exclusions ?? null) ? $v2_exit_exclusions : [];
$pvPre = is_array($v2_prerequisites ?? null) ? $v2_prerequisites : [];
$pvState = is_array($v2_state ?? null) ? $v2_state : [];
$pvAdjustments = is_array($v2_adjustments ?? null) ? $v2_adjustments : [];
$pvDepts = is_array($v2_departments ?? null) ? $v2_departments : [];
$pvRunId = (int) ($pvRun['id'] ?? 0);
$pvStage = (string) ($pvState['stage'] ?? 'not_started');
$pvClearEnabled = !empty($v2_clear_enabled);
$pvClearAdmin = !empty($v2_clear_admin);
$pvPrimary = (string) ($pvState['primary'] ?? '');
$pvTotal = count($pvEmployees);
$pvWithSalary = (int) ($pvPre['employees_with_salary'] ?? 0);
$pvMissingSalary = max(0, $pvTotal - $pvWithSalary);
$pvWithAttendance = (int) ($pvPre['employees_with_attendance_summary'] ?? 0);
$pvOpenCases = (int) ($pvPre['attendance_unresolved_cases'] ?? 0);
$pvMissingAttendance = (int) ($pvPre['employees_without_attendance_summary'] ?? max(0, $pvTotal - $pvWithAttendance));
$pvMissingEvidence = (int) ($pvPre['attendance_missing_evidence_count'] ?? 0);
$pvMissingBank = 0;
foreach ($pvEmployees as $employee) {
    if (($employee['bank_details_status'] ?? 'missing') === 'missing') $pvMissingBank++;
}
$pvInputs = 0;
foreach ($pvAdjustments as $adj) {
    if (strtolower((string) ($adj['status'] ?? '')) === 'active') $pvInputs++;
}
$pvEsc = static function ($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); };
$pvMoney = static function ($value): string { return '₹' . number_format((float) $value, 2); };
$pvUrl = static function ($path): string { return function_exists('site_url') ? site_url($path) : '/index.php/' . ltrim($path, '/'); };
$pvStatus = ['not_started'=>'Not Started','calculated'=>'Draft Generated','finalized'=>'Finalized','paid'=>'Payment Confirmed','released'=>'Payslips Released','legacy'=>'Historical / External'];
$pvCurrentMonth = date('Y-m');
$pvReady = $pvTotal > 0 && $pvMissingSalary === 0 && $pvOpenCases === 0 && $pvMissingAttendance === 0
    && !empty($pvPre['attendance_ready_for_payroll']);
$pvCsrfName = function_exists('csrf_token') ? csrf_token() : '';
$pvCsrfHash = function_exists('csrf_hash') ? csrf_hash() : '';
$pvHasDraft = $pvRunId > 0 && count($pvItems) > 0;
$pvData = $pvHasDraft ? $pvItems : $pvEmployees;
$pvIsDraft = $pvStage === 'calculated';
$pvHasSlips = (int)($pvState['payslips_count'] ?? 0) > 0;
$pvStageLabel = $pvHasSlips && $pvStage === 'paid' ? 'Payslips Generated' : ($pvStatus[$pvStage] ?? ucwords(str_replace('_', ' ', $pvStage)));
$pvActionSpecs = [
 ['calculate', $pvHasDraft ? 'Recalculate Draft' : 'Calculate Payroll', 'calculator', (bool)($pvState['can_calculate']??false), $pvHasDraft ? 'Replaces existing unlocked calculations' : 'Requires complete salary and attendance readiness'],
 ['download', $pvIsDraft ? 'Download Draft' : 'Download Register', 'download', $pvHasDraft, 'Download the saved monthly payroll CSV'],
 ['finalize', 'Review & Finalize', 'lock-keyhole', (bool)($pvState['can_finalize']??false), 'Lock reviewed employee amounts'],
 ['payment', 'Confirm Payment', 'badge-check', (bool)($pvState['can_pay']??false), 'Record that salaries were paid outside HRMS'],
 ['generate-payslips', 'Generate Payslips', 'file-plus-2', (bool)($pvState['can_generate_payslips']??false), 'Create payslip documents after the payroll is finalized'],
 ['release-payslips', 'Release Payslips', 'send', (bool)($pvState['can_release_payslips']??false), 'Release generated payslips to authorized employees'],
];
$pvBlockedReason = $pvStage === 'legacy' ? 'Historical Finance or ERP run: actions are read-only.' : ($pvMissingSalary ? $pvMissingSalary . ' employees need approved salary structures.' : ($pvOpenCases ? $pvOpenCases . ' attendance evidence case(s) must be resolved.' : ($pvMissingAttendance ? $pvMissingAttendance . ' monthly attendance summar' . ($pvMissingAttendance === 1 ? 'y is' : 'ies are') . ' missing.' : 'Complete the earlier payroll action first.')));
$pvFlags = JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_APOS;
$pvEmbedded = !empty($payrollEmbedded);
$pvBuildActions = static function ($mode) use ($pvActionSpecs, $pvEsc, $pvStage, $pvHasDraft, $pvPrimary, $pvBlockedReason, $pvRunId, $pvUrl, $pvClearAdmin, $pvClearEnabled, $pvState) {
    $html = '';
    foreach ($pvActionSpecs as $spec) {
        $pvKey = $spec[0];
        $pvCan = $spec[3];
        if ($mode === 'embedded' && ($pvKey === 'generate-payslips' || $pvKey === 'release-payslips')) {
            continue;
        }
        $pvDone = ($pvStage !== 'legacy' && $pvKey === 'calculate' && $pvHasDraft && !$pvCan)
            || ($pvKey === 'finalize' && in_array($pvStage, array('finalized', 'paid', 'released'), true))
            || ($pvKey === 'payment' && in_array($pvStage, array('paid', 'released'), true))
            || ($pvKey === 'generate-payslips' && (int) ($pvState['payslips_count'] ?? 0) > 0 && !(bool) ($pvState['can_generate_payslips'] ?? false))
            || ($pvKey === 'release-payslips' && $pvStage === 'released');
        if ($mode === 'embedded' && !$pvCan) {
            continue;
        }
        $pvActionTitle = $pvCan ? $spec[4] : ($pvDone ? 'Already completed for this month' : $pvBlockedReason);
        $pvBtnClass = $pvDone ? ' pv2-complete' : ($pvKey === 'payment' && $pvCan ? ' pv2-pay' : ($pvKey === $pvPrimary && $pvCan ? ' pv2-draft' : ($pvCan ? ' pv2-active' : ' pv2-unavailable')));
        $proxy = ($mode === 'embedded' && $pvKey === $pvPrimary) ? ' hidden' : '';
        if ($pvKey === 'download' && $pvCan) {
            $html .= '<a class="pv2-btn pv2-active" href="' . $pvEsc($pvUrl('hrms/admin/payroll/register-download/' . $pvRunId)) . '" title="Download saved employee register as CSV"><i data-lucide="download"></i>' . $pvEsc($spec[1]) . ' <span class="pv2-stage muted">CSV</span></a>';
        } else {
            $html .= '<button type="button" class="pv2-btn' . $pvBtnClass . '"' . ($pvKey !== 'download' ? ' data-pv2-action="' . $pvEsc($pvKey) . '"' : '') . ($pvCan ? '' : ' disabled') . $proxy . ' title="' . $pvEsc($pvActionTitle) . '"><i data-lucide="' . $pvEsc($pvDone ? 'check' : $spec[2]) . '"></i>' . $pvEsc($spec[1]) . '</button>';
        }
    }
    if ($mode === 'embedded') {
        $html .= '<button type="button" class="pv2-btn pv2-active" data-payroll-go="payslips" title="Open Payslip Management for this payroll period"><i data-lucide="file-text"></i>Manage Payslips</button>';
    }
    if ($pvClearAdmin && $pvClearEnabled && ($mode !== 'embedded' || $pvRunId > 0)) {
        $html .= '<button type="button" class="pv2-btn pv2-clear"' . ($pvRunId <= 0 ? ' disabled' : ' data-pv2-clear') . ' title="' . $pvEsc($pvRunId <= 0 ? 'Calculate a payroll run for this month before clearing it.' : 'Clear this company and month so payroll can be processed again.') . '"><i data-lucide="rotate-ccw"></i> Clear Payroll Run</button>';
    }
    return $html;
};
$pvBarActions = $pvBuildActions('bar');
$pvEmbeddedActions = $pvBuildActions('embedded');
$pvRegisterTitle = $pvHasDraft ? ($pvIsDraft ? 'Payroll Draft Register' : 'Employee Payroll Register') : 'Employee Register';
$pvRegisterLead = $pvHasDraft
    ? 'Saved monthly amounts for ' . $pvLabelMonth . '. Review employees, then complete the next action.'
    : 'Salary setup, attendance, and bank readiness for ' . $pvLabelMonth . '.';
$pvEmployeeCount = $pvHasDraft ? count($pvItems) : $pvTotal;
?>
<section class="erp-page pv2<?= $pvEmbedded ? ' is-embedded' : ''; ?>" data-pv2 data-month="<?= $pvEsc($pvMonth); ?>" data-run="<?= $pvRunId; ?>" data-has-draft="<?= $pvHasDraft ? '1' : '0'; ?>" data-action-url="<?= $pvEsc($pvUrl('hrms/admin/payroll-v2/action')); ?>" data-csrf-name="<?= $pvEsc($pvCsrfName); ?>" data-csrf-hash="<?= $pvEsc($pvCsrfHash); ?>">
    <style>
.pv2{font-family:'Outfit',var(--ems-font,system-ui);color:var(--ems-text);width:100%;min-width:0;max-width:1480px;margin:0 auto;display:grid;gap:.85rem}
.pv2 *,.pv2 *::before,.pv2 *::after{box-sizing:border-box}
.pv2 [hidden]{display:none!important}
.pv2 button,.pv2 input,.pv2 select,.pv2 textarea{font:inherit}
.pv2 .pv2-header{background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;padding:1rem 1.15rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap}
.pv2 .pv2-heading{display:flex;align-items:center;gap:.85rem;min-width:0}
.pv2 .pv2-head-icon{display:grid;place-items:center;width:2.65rem;height:2.65rem;flex:none;border-radius:8px;background:var(--ems-primary-soft);color:var(--ems-primary)}
.pv2 svg{width:1rem;height:1rem;flex:none}
.pv2 .pv2-head-icon svg{width:1.3rem;height:1.3rem}
.pv2 .pv2-eyebrow{display:block;text-transform:uppercase;letter-spacing:.08em;font-size:.67rem;font-weight:600;color:var(--ems-primary)}
.pv2 .pv2-heading h1{font-size:1.3rem;line-height:1.2;font-weight:600;margin:.12rem 0;color:var(--ems-text-deep)}
.pv2 .pv2-heading p{font-size:.74rem;color:var(--ems-muted);margin:.2rem 0 0;line-height:1.4}
.pv2 .pv2-actions{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap}
.pv2 .pv2-btn,.pv2 .pv2-iconbtn,.pv2 .pv2-control{display:inline-flex;align-items:center;justify-content:center;gap:.4rem;min-height:2.4rem;background:var(--ems-control-bg);border:1px solid var(--ems-border-control);border-radius:6px;padding:.45rem .7rem;color:var(--ems-text);font-size:.76rem;font-weight:500;text-decoration:none;outline-offset:2px}
.pv2 .pv2-btn,.pv2 .pv2-iconbtn{cursor:pointer;white-space:nowrap}
.pv2 .pv2-iconbtn{width:2.4rem;padding:.5rem}
.pv2 .pv2-btn:hover:not(:disabled),.pv2 .pv2-iconbtn:hover:not(:disabled){background:var(--ems-control-hover-bg)}
.pv2 .pv2-btn.primary{background:var(--ems-primary-gradient);border-color:var(--ems-primary);color:var(--ems-on-primary)}
.pv2 .pv2-btn.primary:hover:not(:disabled){filter:brightness(.96)}
.pv2 button:disabled{opacity:.48;cursor:not-allowed}
.pv2 .pv2-month{width:9.15rem;min-width:0}
.pv2 .pv2-summary{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.7rem}
.pv2 .pv2-metric{min-width:0;background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;padding:.85rem .9rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem}
.pv2 .pv2-metric-copy{min-width:0;display:grid;gap:.2rem}
.pv2 .pv2-metric-copy span{font-size:.69rem;color:var(--ems-muted);font-weight:500}
.pv2 .pv2-metric-copy strong{font-size:1.35rem;font-weight:600;color:var(--ems-text-deep);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.pv2 .pv2-metric-copy small{font-size:.67rem;color:var(--ems-muted);line-height:1.35}
.pv2 .pv2-metric-icon{height:2.4rem;width:2.4rem;flex:none;border-radius:8px;display:grid;place-items:center}
.pv2 .pv2-metric.blue .pv2-metric-icon{background:var(--ems-blue-soft);color:var(--ems-blue)}
.pv2 .pv2-metric.purple .pv2-metric-icon{background:var(--ems-purple-soft);color:var(--ems-purple)}
.pv2 .pv2-metric.orange .pv2-metric-icon{background:var(--ems-orange-soft);color:var(--ems-orange)}
.pv2 .pv2-metric.green .pv2-metric-icon{background:var(--ems-green-soft);color:var(--ems-green)}
.pv2 .pv2-ribbon{display:flex;gap:.7rem;align-items:center;padding:.7rem .9rem;border-radius:8px;border:1px solid var(--ems-border-card);background:var(--ems-blue-soft);color:var(--ems-text-deep);min-width:0}
.pv2 .pv2-ribbon.is-warning{background:var(--ems-orange-soft)}
.pv2 .pv2-ribbon.is-success{background:var(--ems-green-soft)}
.pv2 .pv2-ribbon.is-legacy{background:var(--ems-orange-soft)}
.pv2 .pv2-ribbon>svg{color:var(--ems-primary)}
.pv2 .pv2-ribbon.is-warning>svg,.pv2 .pv2-ribbon.is-legacy>svg{color:var(--ems-orange)}
.pv2 .pv2-ribbon.is-success>svg{color:var(--ems-green)}
.pv2 .pv2-ribbon strong{font-size:.78rem;font-weight:600}
.pv2 .pv2-ribbon span{font-size:.73rem;line-height:1.5;color:var(--ems-text)}
.pv2 .pv2-stage{border-radius:5px;display:inline-flex;align-items:center;gap:.3rem;font-size:.67rem;font-weight:600;padding:.25rem .5rem;background:var(--ems-blue-soft);color:var(--ems-blue)}
.pv2 .pv2-stage.warn{background:var(--ems-orange-soft);color:var(--ems-orange)}
.pv2 .pv2-stage.ok{background:var(--ems-green-soft);color:var(--ems-green)}
.pv2 .pv2-stage.muted{background:var(--ems-surface-soft);color:var(--ems-muted)}
.pv2 .pv2-grid{display:grid;grid-template-columns:minmax(0,1fr);min-width:0;align-items:stretch}
.pv2 .pv2-panel{min-width:0;min-height:0;border:1px solid var(--ems-border-card);border-radius:8px;background:var(--ems-surface);overflow:hidden;display:flex;flex-direction:column}
.pv2 .pv2-panel-head{padding:.85rem 1rem;display:flex;justify-content:space-between;align-items:center;gap:.5rem;border-bottom:1px solid var(--ems-border-light)}
.pv2 .pv2-panel-head h2{font-size:.86rem;font-weight:600;color:var(--ems-text-deep);margin:0}
.pv2 .pv2-panel-head p{font-size:.71rem;color:var(--ems-muted);margin:.17rem 0 0;line-height:1.45}
.pv2 .pv2-listtools{padding:.6rem .85rem;display:flex;align-items:center;gap:.5rem;border-bottom:1px solid var(--ems-border-light);flex-wrap:wrap}
.pv2 .pv2-listtools .pv2-search{flex:1 1 190px;min-width:0}
.pv2 .pv2-listtools .pv2-select{flex:0 1 155px;min-width:115px;max-width:100%}
.pv2 .pv2-searchbox{position:relative;display:block;flex:1 1 220px;min-width:0}
.pv2 .pv2-searchbox>svg{position:absolute;left:12px;top:12px;width:15px;height:15px;color:var(--ems-muted);pointer-events:none}
.pv2 .pv2-searchbox .pv2-search{width:100%;padding-left:35px}
.pv2 .pv2-panel-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;flex-wrap:wrap}
.pv2.is-embedded .pv2-panel-head .pay-v3-count{display:inline-flex;align-items:center;min-height:28px;padding:0 9px;border-radius:7px;background:var(--ems-green-soft);color:var(--ems-green);font-size:10.5px;font-weight:700}
.pv2 .pv2-scroll{max-height:clamp(340px,calc(100dvh - 410px),590px);min-height:0;overflow:auto;overscroll-behavior:contain;flex:0 1 auto}
.pv2 .pv2-table{border-collapse:collapse;width:100%;min-width:730px;font-size:.78rem}
.pv2 .pv2-table th{position:sticky;top:0;z-index:1;text-align:left;background:var(--ems-surface-soft);color:var(--ems-muted);font-weight:600;padding:.7rem .75rem;border-bottom:1px solid var(--ems-border-light)}
.pv2 .pv2-table td{padding:.68rem .75rem;border-bottom:1px solid var(--ems-border-light);vertical-align:middle}
.pv2 .pv2-table tbody tr:hover{background:var(--ems-surface-soft)}
.pv2 .pv2-table tr:last-child td{border-bottom:0}
.pv2 .pv2-table .num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.pv2 .pv2-user{display:flex;align-items:center;gap:.53rem;min-width:0}
.pv2 .pv2-avatar{width:2rem;height:2rem;flex:none;display:grid;place-items:center;border-radius:8px;background:var(--ems-purple-soft);color:var(--ems-purple);font-size:.66rem;font-weight:600}
.pv2 .pv2-user strong{display:block;color:var(--ems-text-deep);font-weight:600}
.pv2 .pv2-user small{display:block;color:var(--ems-muted);font-size:.67rem}
.pv2 .pv2-tbl-btn{border:1px solid var(--ems-border-control);background:var(--ems-control-bg);border-radius:6px;color:var(--ems-primary);padding:.34rem .55rem;font-size:.69rem;cursor:pointer;text-decoration:none;white-space:nowrap}
.pv2 .pv2-tbl-btn:hover{background:var(--ems-primary-soft)}
.pv2 .pv2-row-actions{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}
.pv2 .pv2-empty{display:grid;place-items:center;gap:.35rem;text-align:center;padding:2.6rem 1rem;color:var(--ems-muted);font-size:.76rem}
.pv2 .pv2-empty svg{width:1.45rem;height:1.45rem;color:var(--ems-blue)}
.pv2 .pv2-count{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap;padding:.65rem 1rem;border-top:1px solid var(--ems-border-light);font-size:.72rem;color:var(--ems-muted)}
.pv2 .pv2-commandbar{display:flex;align-items:center;flex-wrap:wrap;gap:.7rem;padding:.8rem 1rem;background:var(--ems-surface);border:1px solid var(--ems-border-card);border-radius:8px;min-width:0}
.pv2 .pv2-command-title{display:flex;align-items:center;gap:.45rem;margin-right:.25rem;font-weight:600;font-size:.78rem;color:var(--ems-text-deep);white-space:nowrap}
.pv2 .pv2-command-title svg{color:var(--ems-purple)}
.pv2 .pv2-command-actions{display:flex;align-items:center;gap:.43rem;flex-wrap:wrap;min-width:0;flex:1}
.pv2 .pv2-command-actions .pv2-btn{min-height:2.35rem}
.pv2 .pv2-btn.pv2-clear{border-color:var(--ems-orange);color:var(--ems-orange);background:var(--ems-orange-soft)}
.pv2 .pv2-btn.pv2-pay{border-color:var(--ems-green);color:var(--ems-green);background:var(--ems-green-soft)}
.pv2 .pv2-btn.pv2-pay:not(:disabled):hover{background:var(--ems-control-hover-bg)}
.pv2 .pv2-btn.pv2-draft{background:var(--ems-primary-gradient);border-color:var(--ems-primary);color:var(--ems-on-primary)}
.pv2 .pv2-btn.pv2-active{border-color:var(--ems-primary);color:var(--ems-primary);background:var(--ems-primary-soft)}
.pv2 .pv2-btn.pv2-complete:disabled{opacity:.7;border-color:var(--ems-green-soft);color:var(--ems-green);background:var(--ems-green-soft)}
.pv2 .pv2-btn.pv2-unavailable{opacity:.48;cursor:not-allowed}
.pv2 .pv2-command-note{width:100%;font-size:.7rem;color:var(--ems-muted);line-height:1.4}
.pv2 .pv2-command-note a{font-weight:600;color:var(--ems-primary);text-decoration:none}
.pv2 .pv2-command-note a:hover{text-decoration:underline}
.pv2 .pv2-link{color:var(--ems-primary);font-size:.71rem;font-weight:600;text-decoration:none}
.pv2 .pv2-link:hover{text-decoration:underline}
.pv2 .pv2-links{border-top:1px solid var(--ems-border-light);padding:.7rem 1rem;display:flex;gap:.8rem;flex-wrap:wrap}
.pv2 .pv2-overlay,.pv2 .pv2-drawer-frame{position:fixed;inset:0;z-index:1400;display:grid;place-items:center;padding:1rem}
.pv2 .pv2-backdrop{position:absolute;inset:0;border:0;background:var(--ems-overlay-bg);backdrop-filter:blur(5px);cursor:pointer}
.pv2 .pv2-modal{position:relative;z-index:1;width:min(29rem,100%);max-height:calc(100dvh - 2rem);overflow:auto;background:var(--ems-surface);border:1px solid var(--ems-border-card);box-shadow:var(--ems-shadow-card);border-radius:8px}
.pv2 .pv2-modal-head,.pv2 .pv2-modal-foot{display:flex;justify-content:space-between;align-items:center;gap:.6rem;padding:.9rem 1rem}
.pv2 .pv2-modal-head{border-bottom:1px solid var(--ems-border-light)}
.pv2 .pv2-modal-head strong{font-size:.9rem;color:var(--ems-text-deep);font-weight:600}
.pv2 .pv2-modal-head p{font-size:.7rem;color:var(--ems-muted);margin:.18rem 0 0}
.pv2 .pv2-modal-foot{border-top:1px solid var(--ems-border-light);justify-content:flex-end}
.pv2 .pv2-modal-content{padding:1rem;display:grid;gap:.7rem;font-size:.76rem;line-height:1.5}
.pv2 .pv2-field{display:grid;gap:.3rem}
.pv2 .pv2-field label{color:var(--ems-muted);font-size:.72rem}
.pv2 .pv2-field .pv2-control{width:100%;min-width:0}
.pv2 .pv2-field textarea{min-height:4.5rem;resize:vertical}
.pv2 .pv2-confirm{display:flex;gap:.4rem;align-items:flex-start;font-size:.72rem;line-height:1.5}
.pv2 .pv2-drawer-frame{z-index:1410;padding:0;grid-template-columns:minmax(0,1fr) minmax(0,28rem);place-items:stretch}
.pv2 .pv2-drawer{z-index:1;position:relative;grid-column:2;background:var(--ems-surface);border-left:1px solid var(--ems-border-card);display:grid;grid-template-rows:auto minmax(0,1fr);min-width:0}
.pv2 .pv2-drawer-body{padding:1rem;overflow:auto;overscroll-behavior:contain;display:grid;align-content:start;gap:.6rem}
.pv2 .pv2-detail{display:flex;justify-content:space-between;align-items:flex-start;gap:.8rem;padding:.58rem 0;border-bottom:1px solid var(--ems-border-light);font-size:.74rem}
.pv2 .pv2-detail span{color:var(--ems-muted)}
.pv2 .pv2-detail strong{text-align:right;color:var(--ems-text-deep);font-weight:600;overflow-wrap:anywhere}
.pv2 .pv2-toast{position:fixed;bottom:1rem;right:1rem;z-index:1450;width:min(24rem,calc(100vw - 2rem));border:1px solid var(--ems-border-card);background:var(--ems-green-soft);border-radius:8px;padding:.8rem 1rem;box-shadow:var(--ems-shadow-card);font-size:.76rem;color:var(--ems-text-deep)}
.pv2 .pv2-toast.error{background:var(--ems-orange-soft)}
@media(max-width:1100px){.pv2 .pv2-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:700px){.pv2 .pv2-header{align-items:stretch}.pv2 .pv2-actions{width:100%;justify-content:flex-start}.pv2 .pv2-summary{grid-template-columns:repeat(2,minmax(0,1fr))}.pv2 .pv2-command-actions{width:100%;flex-basis:100%}.pv2 .pv2-scroll{max-height:clamp(300px,calc(100dvh - 390px),490px)}.pv2 .pv2-drawer-frame{grid-template-columns:1fr}.pv2 .pv2-drawer{grid-column:1}.pv2 .pv2-listtools .pv2-select{flex:1 1 135px}.pv2 .pv2-metric-copy strong{font-size:1.05rem}}

/* Exit visibility is informational and does not enter payroll calculations. */
.pv2-exit-section{margin:0 0 12px;border:1px solid var(--border-color,var(--border));background:var(--card-bg,var(--surface));border-radius:8px;min-width:0}
.pv2-exit-section summary{cursor:pointer;padding:12px 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-weight:500}
.pv2-exit-section summary>span{display:flex;align-items:center;gap:10px}
.pv2-exit-section summary small{font-weight:400;color:var(--text-muted,var(--muted))}
.pv2-exit-list{max-height:220px;overflow-y:auto;overflow-x:hidden;border-top:1px solid var(--border-color,var(--border));padding:4px 12px}
.pv2-exit-row{display:grid;grid-template-columns:minmax(140px,1.3fr) minmax(100px,1fr) minmax(110px,1fr) minmax(165px,1.3fr) auto;align-items:center;gap:12px;padding:10px 4px;border-bottom:1px solid var(--border-color,var(--border));font-size:12px}
.pv2-exit-row:last-child{border-bottom:0}
@media(max-width:1000px){.pv2-exit-row{grid-template-columns:repeat(2,minmax(0,1fr))}.pv2-exit-row>*{min-width:0;overflow-wrap:anywhere}}
    </style>
<?php if (!$pvEmbedded): ?>
<header class="pv2-header">
 <div class="pv2-heading"><span class="pv2-head-icon"><i data-lucide="wallet-cards"></i></span><div><span class="pv2-eyebrow">HRMS / PAYROLL</span><h1>Process Payroll</h1><p>Review employees, calculate salaries and confirm monthly payments.</p></div></div>
 <div class="pv2-actions">
  <button type="button" class="pv2-iconbtn" data-pv2-prev aria-label="Previous month"><i data-lucide="chevron-left"></i></button>
  <input class="pv2-control pv2-month" type="month" aria-label="Payroll month" data-pv2-month value="<?= $pvEsc(substr($pvMonth,0,7)); ?>" max="<?= $pvEsc($pvCurrentMonth); ?>">
  <button type="button" class="pv2-iconbtn" data-pv2-next aria-label="Next month" <?= substr($pvMonth,0,7) >= $pvCurrentMonth ? 'disabled' : ''; ?>><i data-lucide="chevron-right"></i></button>
  <button type="button" class="pv2-btn" data-pv2-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </header>
<section class="pv2-summary" aria-label="Payroll metrics">
 <article class="pv2-metric blue"><div class="pv2-metric-copy"><span><?= $pvHasDraft ? 'Employees in payroll' : 'Eligible employees'; ?></span><strong><?= number_format($pvHasDraft ? count($pvItems) : $pvTotal); ?></strong><small><?= $pvEsc($pvLabelMonth); ?></small></div><span class="pv2-metric-icon"><i data-lucide="users"></i></span></article>
 <?php if ($pvHasDraft): ?>
  <article class="pv2-metric purple"><div class="pv2-metric-copy"><span>Gross earnings</span><strong><?= $pvMoney($pvRun['gross_total'] ?? 0); ?></strong><small>Saved monthly run</small></div><span class="pv2-metric-icon"><i data-lucide="wallet"></i></span></article>
  <article class="pv2-metric orange"><div class="pv2-metric-copy"><span>Deductions</span><strong><?= $pvMoney($pvRun['deduction_total'] ?? 0); ?></strong><small>From employee items</small></div><span class="pv2-metric-icon"><i data-lucide="minus-circle"></i></span></article>
  <article class="pv2-metric green"><div class="pv2-metric-copy"><span>Net payable</span><strong><?= $pvMoney($pvRun['net_payable_total'] ?? 0); ?></strong><small><?= $pvStage === 'paid' || $pvStage === 'released' ? 'Payment confirmed' : 'Awaiting payment'; ?></small></div><span class="pv2-metric-icon"><i data-lucide="badge-indian-rupee"></i></span></article>
 <?php else: ?>
  <article class="pv2-metric purple"><div class="pv2-metric-copy"><span>Salary configured</span><strong><?= number_format($pvWithSalary); ?> / <?= number_format($pvTotal); ?></strong><small><?= $pvMissingSalary ? number_format($pvMissingSalary) . ' need setup' : 'All salaries configured'; ?></small></div><span class="pv2-metric-icon"><i data-lucide="badge-indian-rupee"></i></span></article>
  <article class="pv2-metric orange"><div class="pv2-metric-copy"><span>Attendance exceptions</span><strong><?= number_format($pvOpenCases); ?></strong><small><?= $pvMissingEvidence ? number_format($pvMissingEvidence) . ' lack source-backed evidence' : ($pvMissingAttendance ? number_format($pvMissingAttendance) . ' monthly summaries not ready' : 'Evidence and summaries checked'); ?></small></div><span class="pv2-metric-icon"><i data-lucide="calendar-check"></i></span></article>
  <article class="pv2-metric green"><div class="pv2-metric-copy"><span>Monthly payroll inputs</span><strong><?= number_format($pvInputs); ?></strong><small>Approved active inputs</small></div><span class="pv2-metric-icon"><i data-lucide="sliders-horizontal"></i></span></article>
 <?php endif; ?>
</section>
<?php endif; ?>
<?php if (!$pvEmbedded): ?>
<div class="pv2-ribbon<?= $pvStage === 'legacy' ? ' is-legacy' : (($pvStage==='released'||$pvStage==='paid') ? ' is-success' : ((!$pvReady && !$pvRunId) ? ' is-warning' : '')); ?>">
 <i data-lucide="<?= $pvStage === 'legacy' || (!$pvReady && !$pvRunId) ? 'triangle-alert' : ($pvStage==='released'||$pvStage==='paid' ? 'check-circle-2' : 'info'); ?>"></i>
 <div><strong><?= $pvEsc($pvStageLabel); ?></strong><span> · <?= $pvEsc($pvStage === 'paid' || $pvStage === 'released' ? 'Payment recorded in HRMS. Use Generate/Release Payslips for the next step.' : ($pvState['hint'] ?? '')); ?><?= !$pvRunId && !$pvReady ? ' Resolve ' . ($pvMissingSalary ? $pvMissingSalary . ' missing salary setup(s)' : '') . ($pvMissingSalary && ($pvOpenCases || $pvMissingAttendance) ? ' and ' : '') . ($pvOpenCases ? $pvOpenCases . ' attendance evidence case(s)' : '') . ($pvMissingAttendance ? ($pvOpenCases ? ' plus ' : '') . $pvMissingAttendance . ' missing monthly summar' . ($pvMissingAttendance === 1 ? 'y' : 'ies') : '') . ' before calculation.' : ''; ?><?= !$pvRunId && $pvMissingBank ? ' ' . $pvMissingBank . ' employee(s) have no payroll bank details; this is a warning and does not block calculation.' : ''; ?></span></div>
</div>
<section class="pv2-commandbar" aria-label="Payroll processing actions">
 <div class="pv2-command-title"><i data-lucide="list-checks"></i><span>Next payroll action</span></div>
 <div class="pv2-command-actions"><?= $pvBarActions; ?></div>
 <?php if ($pvClearAdmin && $pvClearEnabled): ?>
 <div class="pv2-command-note">Clear Payroll Run removes this month's calculations, payment mark, and active payslips for the selected company only. Salary, attendance, other months, and Finance or bank records stay in place.</div>
 <?php endif; ?>
 <?php if (!$pvRunId && !$pvReady): ?>
 <div class="pv2-command-note">To unlock calculation, open each missing-salary employee from the register. That opens Employees → Employee Details → Employee Setup → Salary Structure. Resolve attendance evidence in <a href="#attendance-workbench" data-route="attendance-workbench">Attendance Workbench ↗</a>. Bank details remain optional and do not block calculation.</div>
 <?php elseif (in_array($pvStage, ['paid','released'], true)): ?>
 <div class="pv2-command-note">Payment recorded in HRMS is not an external bank confirmation. Generate and release payslips with the actions above. Employees only see released payslips they are authorized to open.</div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php if ($pvExcluded): ?>
<section class="pv2-exit-section" aria-label="Employees excluded from regular payroll">
  <details>
    <summary><span><i data-lucide="user-round-x"></i> Excluded by Exit Management <span class="pv2-stage warn"><?= count($pvExcluded); ?> employee(s)</span></span><small>Last working date / Full &amp; Final Settlement · excluded from payable totals</small></summary>
    <div class="pv2-exit-list">
      <?php foreach ($pvExcluded as $ex): ?>
        <div class="pv2-exit-row"><strong><?= $pvEsc($ex['display_name'] ?? 'Employee'); ?></strong><span><?= $pvEsc($ex['employee_code'] ?? ''); ?></span><span><?= $pvEsc(ucwords(str_replace('_', ' ', (string) ($ex['exit_type'] ?? 'Exit')))); ?></span><span>Last working day: <?= $pvEsc($ex['confirmed_last_working_date'] ?? 'Not set'); ?></span><span class="pv2-stage muted"><?= $pvEsc(ucwords(str_replace('_',' ',(string)($ex['exit_status']??'')))); ?></span></div>
                    <?php endforeach; ?>
            </div>
  </details>
        </section>
<?php endif; ?>
<?php if (!$pvHasDraft || $pvIsDraft): ?>
<section class="pv2-panel" aria-label="Monthly adjustments" data-pv2-adjustments data-adjust-url="<?= $pvEsc($pvUrl('hrms/admin/payroll/adjustments/save')); ?>">
  <header class="pv2-panel-head"><div><h2>Monthly Adjustments</h2><p>Authorized one-time bonuses, incentives, arrears, recoveries and reimbursements for <?= $pvEsc($pvLabelMonth); ?>. Approved rows apply once on draft calculation.</p></div><span class="<?= $pvEmbedded ? 'pay-v3-count' : 'pv2-stage ' . ($pvInputs > 0 ? 'ok' : 'muted'); ?>"><?= (int) $pvInputs; ?> active</span></header>
  <form class="pv2-listtools" data-pv2-adjust-form style="align-items:end;flex-wrap:wrap">
    <div class="pv2-field" style="min-width:180px;flex:1"><label for="pv2-adj-user">Employee</label><select class="pv2-control pv2-select" id="pv2-adj-user" name="user_id" required><option value="">Select employee</option><?php foreach ($pvEmployees as $adjEmp): ?><option value="<?= (int) ($adjEmp['employee_id'] ?? 0); ?>"><?= $pvEsc(($adjEmp['display_name'] ?? 'Employee') . ' · ' . ($adjEmp['employee_code'] ?? '')); ?></option><?php endforeach; ?></select></div>
    <div class="pv2-field" style="min-width:140px"><label for="pv2-adj-type">Type</label><select class="pv2-control pv2-select" id="pv2-adj-type" name="adjustment_type"><option value="bonus">Bonus</option><option value="addition">Incentive / arrears</option><option value="deduction">Recovery / deduction</option><option value="reimbursement">Reimbursement</option><option value="penalty">Penalty</option></select></div>
    <div class="pv2-field" style="min-width:140px"><label for="pv2-adj-key">Key</label><input class="pv2-control" id="pv2-adj-key" name="adjustment_key" maxlength="60" placeholder="bonus_special" required></div>
    <div class="pv2-field" style="min-width:110px"><label for="pv2-adj-amount">Amount</label><input class="pv2-control" id="pv2-adj-amount" type="number" min="0.01" step="0.01" name="amount" required></div>
    <div class="pv2-field" style="min-width:180px;flex:1"><label for="pv2-adj-notes">Reason / source reference</label><input class="pv2-control" id="pv2-adj-notes" name="notes" maxlength="500" placeholder="Approval note or source reference"></div>
    <input type="hidden" name="payroll_month" value="<?= $pvEsc($pvMonth); ?>">
    <input type="hidden" name="status" value="active">
    <button type="submit" class="pv2-btn primary" <?= empty($pvState['can_calculate']) && $pvHasDraft && !$pvIsDraft ? 'disabled' : ''; ?>><i data-lucide="plus"></i> Save adjustment</button>
  </form>
  <div class="pv2-scroll" style="max-height:220px"><table class="pv2-table"><thead><tr><th>Employee</th><th>Type</th><th>Key</th><th class="num">Amount</th><th>Status</th><th>Notes</th></tr></thead><tbody data-pv2-adjust-rows>
  <?php if (!$pvAdjustments): ?><tr data-pv2-adjust-empty><td colspan="6" style="text-align:center;color:var(--ems-muted)">No monthly adjustments for this period yet.</td></tr>
  <?php else: foreach ($pvAdjustments as $adj): ?>
    <tr><td><?= $pvEsc(($adj['display_name'] ?? 'Employee') . ' · ' . ($adj['employee_code'] ?? '')); ?></td><td><?= $pvEsc(ucwords(str_replace('_', ' ', (string) ($adj['adjustment_type'] ?? '')))); ?></td><td><?= $pvEsc($adj['adjustment_key'] ?? ''); ?></td><td class="num"><?= $pvMoney($adj['amount'] ?? 0); ?></td><td><span class="pv2-stage"><?= $pvEsc(ucfirst((string) ($adj['status'] ?? ''))); ?></span></td><td><?= $pvEsc($adj['notes'] ?? $adj['title'] ?? ''); ?></td></tr>
  <?php endforeach; endif; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<div class="pv2-grid">
 <section class="pv2-panel" aria-label="Employee register" data-pay-register>
  <header class="pv2-panel-head"><div><h2><?= $pvEsc($pvRegisterTitle); ?></h2><p><?= $pvEsc($pvRegisterLead); ?><?php if (!$pvHasDraft && ($pvMissingAttendance || $pvOpenCases || $pvMissingEvidence)): ?> Resolve attendance evidence in <a href="#attendance-workbench" data-route="attendance-workbench">Attendance Workbench</a>.<?php endif; ?><?php if (!$pvHasDraft && $pvMissingBank): ?> Missing bank details do not block calculation.<?php endif; ?></p></div><?php if ($pvEmbedded): ?><div class="pv2-panel-actions"><?= $pvEmbeddedActions; ?><span class="pay-v3-count"><?= number_format($pvEmployeeCount); ?> employees</span></div><?php else: ?><span class="pv2-stage <?= $pvHasDraft ? ($pvStage === 'paid' || $pvStage === 'released' ? 'ok' : '') : ($pvReady ? 'ok' : 'warn'); ?>"><?= $pvHasDraft ? $pvEsc($pvStageLabel) : ($pvReady ? 'Ready' : 'Action Needed'); ?></span><?php endif; ?></header>
  <div class="pv2-listtools pv2-toolbar"><label class="pv2-searchbox"><i data-lucide="search"></i><input type="search" class="pv2-control pv2-search" data-pv2-search placeholder="Search employee, code or status..." aria-label="Search employees"></label><select class="pv2-control pv2-select" data-pv2-dept aria-label="Department"><option value="">All departments</option><?php foreach ($pvDepts as $dept): ?><option value="<?= (int)($dept['id']??0); ?>"><?= $pvEsc($dept['department_name']??'Department'); ?></option><?php endforeach; ?></select><select class="pv2-control pv2-select" data-pv2-status aria-label="Employee readiness"><option value="">All statuses</option><?php if (!$pvHasDraft): ?><option value="missing">Salary missing</option><option value="ready">Salary configured</option><option value="attendance">Attendance pending</option><option value="bank">Bank details missing</option><?php else: ?><option value="paid">Paid</option><option value="pending">Pending payment</option><?php endif; ?></select><button type="button" class="pv2-btn" data-pv2-clear-filters>Clear</button></div>
  <div class="pv2-scroll"><table class="pv2-table"><thead><tr><th>Employee</th><th>Department</th><?php if ($pvHasDraft): ?><th class="num">Gross</th><th class="num">Deductions</th><th class="num">Net Pay</th><th>Payment</th><?php else: ?><th>Salary setup</th><th>Attendance</th><th>Bank details</th><th class="num">Monthly gross</th><?php endif; ?><th>Action</th></tr></thead><tbody>
  <?php if ($pvHasDraft): foreach ($pvItems as $item):
    $pvName = (string) ($item['employee_name_snapshot'] ?? $item['display_name_snapshot'] ?? 'Employee');
    $pvCode = (string) ($item['employee_code_snapshot'] ?? '');
    $pvPayment = strtolower((string) ($item['payment_status'] ?? 'pending'));
  ?><tr data-pv2-row data-search="<?= $pvEsc(strtolower($pvName . ' ' . $pvCode)); ?>" data-dept="<?= (int)($item['department_id']??0); ?>" data-status="<?= $pvEsc($pvPayment === 'paid' ? 'paid' : 'pending'); ?>"><td><div class="pv2-user"><span class="pv2-avatar"><?= $pvEsc(strtoupper(substr($pvName,0,2))); ?></span><div><strong><?= $pvEsc($pvName); ?></strong><small><?= $pvEsc($pvCode ?: 'No employee code'); ?></small></div></div></td><td><?= $pvEsc($item['department_name']??'Not assigned'); ?></td><td class="num"><?= $pvMoney($item['gross_earnings']??0); ?></td><td class="num"><?= $pvMoney($item['employee_deduction_total']??0); ?></td><td class="num"><strong><?= $pvMoney($item['net_payable']??0); ?></strong></td><td><span class="pv2-stage <?= $pvPayment === 'paid' ? 'ok' : 'muted'; ?>"><?= $pvEsc(ucwords(str_replace('_',' ',$pvPayment))); ?></span></td><td><button class="pv2-tbl-btn" type="button" data-pv2-detail="<?= (int)($item['id']??0); ?>">View</button></td></tr>
  <?php endforeach; else: foreach ($pvEmployees as $item):
    $pvName = (string) ($item['display_name']??'Employee');
    $pvCode = (string) ($item['employee_code']??'');
    $pvSalary = (int) ($item['salary_structure_id']??0) > 0 && (float) ($item['salary_monthly_gross']??0) > 0;
    $pvAttendance = in_array((string)($item['attendance_status']??''),['calculated','locked'],true);
    $pvEvidenceMissing = !empty($item['attendance_evidence_missing']);
    $pvMissingDays = (int) ($item['attendance_missing_days']??0);
    $pvBankStatus = (string)($item['bank_details_status']??'missing');
    $pvHasBank = $pvBankStatus !== 'missing';
    $pvReadyStatus = (string) ($item['readiness_status'] ?? ($pvSalary && $pvAttendance && !$pvEvidenceMissing ? ($pvHasBank ? 'ready' : 'needs_attention') : 'blocked'));
    $pvReadyReason = (string) ($item['readiness_reason'] ?? ($pvSalary ? ($pvEvidenceMissing ? 'Monthly attendance unresolved' : ($pvHasBank ? 'Ready' : 'Payroll bank destination missing')) : 'Salary structure missing'));
    $pvReadyClass = $pvReadyStatus === 'ready' ? 'ok' : ($pvReadyStatus === 'blocked' ? 'warn' : 'muted');
    $pvReadyLabel = $pvReadyStatus === 'ready' ? 'Ready' : ($pvReadyStatus === 'blocked' ? 'Blocked' : 'Needs Attention');
  ?><tr data-pv2-row data-search="<?= $pvEsc(strtolower($pvName . ' ' . $pvCode . ' ' . $pvReadyReason)); ?>" data-dept="<?= (int)($item['department_id']??0); ?>" data-status="<?= $pvSalary ? ($pvReadyStatus === 'ready' ? 'ready' : 'missing') : 'missing'; ?>" data-attendance="<?= $pvAttendance && !$pvEvidenceMissing ? 'ready' : 'attendance'; ?>" data-bank="<?= $pvHasBank ? 'available' : 'missing'; ?>"><td><div class="pv2-user"><span class="pv2-avatar"><?= $pvEsc(strtoupper(substr($pvName,0,2))); ?></span><div><strong><?= $pvEsc($pvName); ?></strong><small><?= $pvEsc($pvCode?:'No employee code'); ?></small></div></div></td><td><?= $pvEsc($item['department_name']??'Not assigned'); ?></td><td><span class="pv2-stage <?= $pvSalary ? 'ok' : 'warn'; ?>" title="<?= $pvEsc($pvReadyReason); ?>"><?= $pvSalary ? 'Configured' : 'Missing salary'; ?></span><div><span class="pv2-stage <?= $pvReadyClass; ?>"><?= $pvEsc($pvReadyLabel); ?></span></div></td><td><span class="pv2-stage <?= $pvEvidenceMissing ? 'warn' : ($pvAttendance ? 'ok' : 'muted'); ?>"><?= $pvEvidenceMissing ? ('Evidence missing' . ($pvMissingDays > 0 ? ' · ' . $pvMissingDays . ' days' : '')) : ($pvAttendance ? 'Summary ready' : 'Summary pending'); ?></span></td><td><span class="pv2-stage <?= $pvHasBank ? ($pvBankStatus === 'verified' ? 'ok' : 'muted') : 'warn'; ?>"><?= $pvHasBank ? $pvEsc(ucwords(str_replace('_',' ',$pvBankStatus))) : 'Not configured'; ?></span></td><td class="num"><?= $pvSalary ? $pvMoney($item['salary_monthly_gross']??0) : '—'; ?></td><td><div class="pv2-row-actions"><?php if (!$pvSalary): ?><button type="button" class="pv2-tbl-btn" data-pv2-salary-user="<?= (int)($item['employee_id']??0); ?>">Open Salary Setup</button><?php endif; ?><button class="pv2-tbl-btn" type="button" data-pv2-detail="<?= (int)($item['employee_id']??0); ?>">View</button></div></td></tr>
  <?php endforeach; endif; ?></tbody></table><div class="pv2-empty" data-pv2-empty <?= $pvData ? 'hidden' : ''; ?>><i data-lucide="users-round"></i><strong><?= $pvData ? 'No matching employees' : 'No eligible employees for this month'; ?></strong><span><?= $pvData ? 'Try clearing filters.' : 'Verify the selected month and Employee Master records.'; ?></span></div></div>
  <footer class="pv2-count"><span data-pv2-count><?= count($pvData); ?> of <?= count($pvData); ?> employees</span><span><?= $pvHasDraft ? 'Saved monthly payroll amounts · Download CSV from Payroll actions' : 'Monthly summaries must be backed by attendance evidence'; ?></span></footer>
        </section>
                </div>
<div class="pv2-overlay" data-pv2-modal hidden><button class="pv2-backdrop" type="button" data-pv2-close aria-label="Close confirmation"></button><form class="pv2-modal" data-pv2-form role="dialog" aria-modal="true" aria-label="Confirm payroll action"><header class="pv2-modal-head"><div><strong data-pv2-modal-title>Confirm payroll action</strong><p><?= $pvEsc($pvLabelMonth); ?></p></div><button class="pv2-iconbtn" type="button" data-pv2-close aria-label="Close"><i data-lucide="x"></i></button></header><div class="pv2-modal-content"><p data-pv2-description></p><div data-pv2-payment-fields hidden><div class="pv2-field"><label for="pv2-payment-date">Payment date</label><input class="pv2-control" id="pv2-payment-date" type="date" name="payment_date" value="<?= $pvEsc(date('Y-m-d')); ?>" max="<?= $pvEsc(date('Y-m-d')); ?>"></div><div class="pv2-field"><label for="pv2-payment-method">Payment method</label><select class="pv2-control" id="pv2-payment-method" name="payment_method"><option value="bank_transfer">Bank transfer / NEFT</option><option value="upi">UPI</option><option value="cheque">Cheque</option><option value="cash">Cash</option><option value="manual">Manual / other recorded payout</option></select></div><div class="pv2-field"><label for="pv2-payment-ref">Payment reference / evidence</label><input class="pv2-control" id="pv2-payment-ref" name="payment_reference" maxlength="190" placeholder="Bank reference / transaction ID"></div><div class="pv2-field"><label for="pv2-payment-note">Internal note (optional)</label><textarea class="pv2-control" id="pv2-payment-note" name="payment_note" maxlength="1000"></textarea></div><p class="pv2-command-note" style="margin:0">This records payment confirmation inside HRMS. It does not prove an external bank transfer by itself.</p><label class="pv2-confirm"><input type="checkbox" name="confirm_payment" value="1" data-pv2-paid-confirm>I confirm these salaries have been paid outside HRMS and I am recording that fact here.</label></div></div><footer class="pv2-modal-foot"><button type="button" class="pv2-btn" data-pv2-close>Cancel</button><button type="submit" class="pv2-btn primary" data-pv2-submit>Confirm</button></footer></form></div>
<?php if ($pvClearAdmin && $pvClearEnabled && $pvRunId > 0): ?>
<div class="pv2-overlay" data-pv2-clear-overlay hidden>
 <button class="pv2-backdrop" type="button" data-pv2-clear-close aria-label="Close clear payroll"></button>
 <form class="pv2-modal" data-pv2-clear-form role="dialog" aria-modal="true" aria-labelledby="pv2-clear-title">
  <header class="pv2-modal-head"><div><strong id="pv2-clear-title">Clear Payroll Run</strong><p><?= $pvEsc($pvLabelMonth); ?> · Run #<?= $pvRunId; ?></p></div><button type="button" class="pv2-iconbtn" data-pv2-clear-close aria-label="Close"><i data-lucide="x"></i></button></header>
  <div class="pv2-modal-content">
   <p data-pv2-clear-summary>Checking this payroll run…</p>
   <div data-pv2-clear-details></div>
   <div class="pv2-field"><label for="pv2-clear-confirm">Type <strong>CLEAR PAYROLL</strong> to confirm</label><input class="pv2-control" id="pv2-clear-confirm" data-pv2-clear-confirm autocomplete="off" spellcheck="false"></div>
            </div>
  <footer class="pv2-modal-foot"><button class="pv2-btn" type="button" data-pv2-clear-close>Cancel</button><button type="submit" class="pv2-btn pv2-clear" data-pv2-clear-submit disabled>Clear Payroll Run</button></footer>
 </form>
    </div>
<?php endif; ?>
<div class="pv2-drawer-frame" data-pv2-drawer hidden><button class="pv2-backdrop" type="button" data-pv2-close-drawer aria-label="Close employee details"></button><aside class="pv2-drawer" role="dialog" aria-modal="true" aria-label="Employee payroll details"><header class="pv2-modal-head"><strong data-pv2-detail-title>Employee details</strong><button class="pv2-iconbtn" type="button" data-pv2-close-drawer aria-label="Close"><i data-lucide="x"></i></button></header><div class="pv2-drawer-body" data-pv2-detail-body></div></aside></div>
<div class="pv2-toast" data-pv2-toast role="status" aria-live="polite" hidden></div>
<script type="application/json" data-pv2-data><?= json_encode($pvData, $pvFlags); ?></script>
    <script>
(function(){'use strict';
var root=document.querySelector('[data-pv2]');if(!root||root.dataset.ready==='yes')return;root.dataset.ready='yes';
var month=root.querySelector('[data-pv2-month]'),modal=root.querySelector('[data-pv2-modal]'),form=root.querySelector('[data-pv2-form]'),drawer=root.querySelector('[data-pv2-drawer]'),toast=root.querySelector('[data-pv2-toast]');
var rows=Array.prototype.slice.call(root.querySelectorAll('[data-pv2-row]')),items=[];
try{items=JSON.parse(root.querySelector('[data-pv2-data]').textContent||'[]')||[]}catch(e){items=[]}
var busy=false,action='';
function esc(v){return String(v===null||v===undefined?'':v).replace(/[&<>"']/g,function(ch){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]})}
function money(n){return '₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2})}
function notice(t,error){if(!toast)return;toast.textContent=t;toast.classList.toggle('error',!!error);toast.hidden=false}
function close(){if(!busy&&modal)modal.hidden=true;if(drawer)drawer.hidden=true}
function render(){if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function')return window.HRMS_ADMIN.renderCurrentRoute();window.location.reload()}
function gotoMonth(v){var maxMonth=month&&month.max?month.max:(new Date().getFullYear()+'-'+String(new Date().getMonth()+1).padStart(2,'0'));if(!/^\d{4}-(0[1-9]|1[0-2])$/.test(v)||v>maxMonth)return;var url=new URL(window.location.href);url.searchParams.set('month',v+'-01');url.hash='payroll';window.history.replaceState(null,'',url.pathname+url.search+url.hash);render()}
if(month){month.addEventListener('change',function(){gotoMonth(month.value)});root.querySelectorAll('[data-pv2-prev],[data-pv2-next]').forEach(function(btn){btn.addEventListener('click',function(){var x=(month.value||'').split('-'),d=new Date(Number(x[0]),Number(x[1])-1+(btn.hasAttribute('data-pv2-prev')?-1:1),1),v=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0');gotoMonth(v)})});}
var refreshBtn=root.querySelector('[data-pv2-refresh]');if(refreshBtn)refreshBtn.addEventListener('click',render);
function filter(){var q=root.querySelector('[data-pv2-search]').value.trim().toLowerCase(),d=root.querySelector('[data-pv2-dept]').value,s=root.querySelector('[data-pv2-status]').value,shown=0;rows.forEach(function(r){var statusOk=!s||r.dataset.status===s||(s==='attendance'&&r.dataset.attendance==='attendance')||(s==='bank'&&r.dataset.bank==='missing'),ok=(!q||r.dataset.search.indexOf(q)!==-1)&&(!d||r.dataset.dept===d)&&statusOk;r.hidden=!ok;if(ok)shown++});var empty=root.querySelector('[data-pv2-empty]');empty.hidden=shown>0;empty.querySelector('strong').textContent=rows.length?'No matching employees':'No eligible employees for this month';empty.querySelector('span').textContent=rows.length?'Clear search or filters to view employees.':'Check your selected month and Employee Master records.';root.querySelector('[data-pv2-count]').textContent=shown+' of '+rows.length+' employees'}
['[data-pv2-search]','[data-pv2-dept]','[data-pv2-status]'].forEach(function(q){root.querySelector(q).addEventListener(q.indexOf('search')>=0?'input':'change',filter)});
var clearFilters=root.querySelector('[data-pv2-clear-filters]');if(clearFilters)clearFilters.addEventListener('click',function(){root.querySelector('[data-pv2-search]').value='';root.querySelector('[data-pv2-dept]').value='';root.querySelector('[data-pv2-status]').value='';filter()});
var labels={'calculate':'Calculate Payroll','finalize':'Review & Finalize','payment':'Confirm Payment','generate-payslips':'Generate Payslips','release-payslips':'Release Payslips'};
var help={'calculate':'Calculate a saved payroll draft using salary structures, attendance, leave, overtime and approved inputs. Recalculating replaces unlocked draft totals.','finalize':'Lock the reviewed employee amounts. Locked periods cannot be recalculated from this workspace.','payment':'Record that salaries were paid outside HRMS. This does not move money and is not an external bank confirmation.','generate-payslips':'Save payslip details after the payroll is finalized. Generation is separate from release.','release-payslips':'Release generated payslips so employees can open them. Payment does not have to be confirmed first.'};
root.querySelectorAll('[data-pv2-action]').forEach(function(b){b.addEventListener('click',function(){if(busy)return;action=b.dataset.pv2Action;if(!labels[action])return;modal.hidden=false;toast.hidden=true;root.querySelector('[data-pv2-modal-title]').textContent=action==='calculate'&&Number(root.dataset.run)>0?'Recalculate Payroll':labels[action];root.querySelector('[data-pv2-description]').textContent=help[action];root.querySelector('[data-pv2-payment-fields]').hidden=action!=='payment';root.querySelector('[data-pv2-submit]').textContent=action==='payment'?'Confirm Payment Recorded':action==='calculate'?'Confirm Calculation':'Confirm '+labels[action];var paidConfirm=root.querySelector('[data-pv2-paid-confirm]');if(paidConfirm)paidConfirm.checked=false})});
root.querySelectorAll('[data-pv2-close],[data-pv2-close-drawer]').forEach(function(b){b.addEventListener('click',close)});
function line(label,value){return '<div class="pv2-detail"><span>'+esc(label)+'</span><strong>'+esc(value)+'</strong></div>'}
function openSalarySetup(userId){userId=Number(userId||0);if(userId<=0)return;try{sessionStorage.setItem('hrms_employee_open_tab','salary');sessionStorage.setItem('hrms_salary_preselect_user_id',String(userId));sessionStorage.setItem('hrms_salary_preselect_month',root.dataset.month||'')}catch(e){}if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.navigate==='function'){window.HRMS_ADMIN.navigate('employee-details',{employee_id:String(userId)});return}var url=new URL(window.location.href);url.searchParams.set('employee_id',String(userId));url.hash='employee-details';window.location.href=url.pathname+url.search+url.hash}
root.addEventListener('click',function(event){var link=event.target.closest('[data-pv2-salary-user]');if(!link||!root.contains(link))return;event.preventDefault();openSalarySetup(link.getAttribute('data-pv2-salary-user')||link.dataset.pv2SalaryUser)});
root.querySelectorAll('[data-pv2-detail]').forEach(function(b){b.addEventListener('click',function(){var id=Number(b.dataset.pv2Detail),item=items.find(function(x){return Number(x.id||x.employee_id)===id});if(!item)return;var calculated=Number(root.dataset.hasDraft)>0,name=item.employee_name_snapshot||item.display_name_snapshot||item.display_name||'Employee';root.querySelector('[data-pv2-detail-title]').textContent=name;var html=line('Employee code',item.employee_code_snapshot||item.employee_code||'—')+line('Department',item.department_name||'Not assigned');if(calculated){html+=line('Gross earnings',money(item.gross_earnings))+line('Employee deductions',money(item.employee_deduction_total))+line('Basic salary',money(item.basic_salary))+line('Overtime',money(item.overtime_amount))+line('Loss of pay',money(item.lop_deduction))+line('Net salary',money(item.net_payable))+line('Payment',item.payment_status||'Pending')}else{html+=line('Salary structure',item.salary_structure_id?'Configured':'Missing');html+=line('Monthly gross',item.salary_structure_id?money(item.salary_monthly_gross):'Not configured');html+=line('Attendance summary',item.attendance_summary_id?(item.attendance_status||'Available'):'Summary pending');html+=line('Attendance evidence',item.attendance_evidence_missing?'No source-backed evidence for this month':'No missing-evidence blocker');html+=line('Readiness',item.readiness_status||'—');html+=line('Readiness reason',item.readiness_reason||'—');html+=line('Bank destination',item.bank_details_status==='missing'?'Payroll bank account not configured (blocks payment, not draft)':(item.payroll_bank_account_label||item.bank_details_status||'Available'));html+=line('Joining date',item.joining_date||'—');if(!item.salary_structure_id)html+='<button type="button" class="pv2-tbl-btn" data-pv2-salary-user="'+Number(item.employee_id||0)+'">Open Salary Setup</button>'}root.querySelector('[data-pv2-detail-body]').innerHTML=html;drawer.hidden=false})});
root.addEventListener('keydown',function(e){if(e.key==='Escape')close()});
form.addEventListener('submit',function(event){event.preventDefault();if(busy||!action)return;var params=new URLSearchParams();params.set('month',root.dataset.month);params.set('run_id',root.dataset.run||'0');params.set('action',action);if(action==='payment'){if(!root.querySelector('[data-pv2-paid-confirm]').checked){notice('Confirm the payment declaration before proceeding.',true);return}new FormData(form).forEach(function(v,k){params.set(k,v)})}if(root.dataset.csrfName)params.set(root.dataset.csrfName,root.dataset.csrfHash);busy=true;var btn=root.querySelector('[data-pv2-submit]');btn.disabled=true;fetch(root.dataset.actionUrl,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},body:params.toString()}).then(function(resp){return resp.json().catch(function(){return {message:'The server returned an invalid response. Please reload.'}}).then(function(payload){if(!resp.ok||payload.success!==true)throw new Error(payload.message||'Payroll action failed');return payload})}).then(function(res){modal.hidden=true;notice(res.message||'Payroll updated.');render()}).catch(function(err){notice(err.message||'Could not update payroll.',true)}).finally(function(){busy=false;btn.disabled=false})});
var clearButton=root.querySelector('[data-pv2-clear]');
var clearOverlay=root.querySelector('[data-pv2-clear-overlay]');
if(clearButton&&clearOverlay){
 var clearForm=root.querySelector('[data-pv2-clear-form]'),clearSubmit=root.querySelector('[data-pv2-clear-submit]'),clearConfirm=root.querySelector('[data-pv2-clear-confirm]'),clearSummary=root.querySelector('[data-pv2-clear-summary]'),clearDetails=root.querySelector('[data-pv2-clear-details]'),canClear=false;
 function clearClose(){if(!busy)clearOverlay.hidden=true}
 function clearReady(){clearSubmit.disabled=!canClear||clearConfirm.value!=='CLEAR PAYROLL'}
 clearOverlay.querySelectorAll('[data-pv2-clear-close]').forEach(function(x){x.addEventListener('click',clearClose)});
 clearConfirm.addEventListener('input',clearReady);
 function clearRequest(verb,confirmation){var params=new URLSearchParams();params.set('month',root.dataset.month);params.set('run_id',root.dataset.run);params.set('action',verb);if(confirmation)params.set('confirmation',confirmation);if(root.dataset.csrfName)params.set(root.dataset.csrfName,root.dataset.csrfHash);return fetch(root.dataset.actionUrl,{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest','Content-Type':'application/x-www-form-urlencoded'},body:params.toString()}).then(function(resp){return resp.json().catch(function(){return {message:'Invalid server response'}}).then(function(x){if(!resp.ok||x.success!==true)throw new Error(x.message||'Clear request failed');return x.data||x})})}
 function listBlock(title,rows){var html='<div class="pv2-detail"><span>'+esc(title)+'</span><strong></strong></div>';(rows||[]).forEach(function(row){html+='<div class="pv2-detail"><span></span><strong>'+esc(row)+'</strong></div>'});return html}
 clearButton.addEventListener('click',function(){if(busy)return;clearOverlay.hidden=false;clearConfirm.value='';canClear=false;clearReady();clearSummary.textContent='Checking this payroll run…';clearDetails.innerHTML='';clearRequest('clear-payroll-preview').then(function(data){canClear=!!data.can_clear;clearSummary.textContent=canClear?(data.brand_name||'Selected company')+' · '+(data.month_label||'')+' · Run #'+Number(data.run_id||0)+'.':(data.blocked_reasons||['This payroll run cannot be cleared.']).join(' ');clearDetails.innerHTML=line('Employees',String(data.employee_count||0))+line('Payroll status',data.run_status||'—')+line('Payment',data.payment_status||'—')+line('Generated payslips',String(data.payslips_generated||0))+line('Released payslips',String(data.payslips_released||0))+line('Payslip documents',String(data.document_count||0))+listBlock('Will reset',data.will_reset)+listBlock('Will keep',data.will_preserve);clearReady()}).catch(function(e){canClear=false;clearSummary.textContent=e.message||'Could not preview this payroll run.';clearReady()})});
 clearForm.addEventListener('submit',function(e){e.preventDefault();if(busy||!canClear||clearConfirm.value!=='CLEAR PAYROLL'){clearSummary.textContent='Type CLEAR PAYROLL exactly.';return}busy=true;clearSubmit.disabled=true;clearRequest('clear-payroll','CLEAR PAYROLL').then(function(res){clearOverlay.hidden=true;notice(res.message||'Payroll run cleared.');render()}).catch(function(err){clearSummary.textContent=err.message||'Clear failed.';clearReady()}).finally(function(){busy=false})});
}
filter();if(window.lucide&&typeof window.lucide.createIcons==='function')window.lucide.createIcons();
var adjustRoot=root.querySelector('[data-pv2-adjustments]'),adjustForm=root.querySelector('[data-pv2-adjust-form]');
if(adjustRoot&&adjustForm){
 adjustForm.addEventListener('submit',function(event){
  event.preventDefault();
  if(busy)return;
  var params=new FormData(adjustForm);
  if(root.dataset.csrfName)params.set(root.dataset.csrfName,root.dataset.csrfHash);
  busy=true;
  fetch(adjustRoot.getAttribute('data-adjust-url'),{method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:params})
   .then(function(resp){return resp.json().catch(function(){return {message:'Invalid server response'}}).then(function(payload){if(!resp.ok||payload.success!==true)throw new Error(payload.message||'Unable to save adjustment');return payload})})
   .then(function(res){notice(res.message||'Adjustment saved.');render()})
   .catch(function(err){notice(err.message||'Unable to save adjustment.',true)})
   .finally(function(){busy=false});
 });
}
    })();
    </script>
</section>
