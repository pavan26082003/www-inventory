<?php
/**
 * HRMS Payroll Overview — AUTHORITATIVE runtime partial.
 * Resolved via HRMSBaseController::resolveHrmsPageView('payroll-overview') → payroll/overview
 * PHP 7.4.33 compatible.
 */

if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('payov_money')) {
    function payov_money($value) {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('payov_num')) {
    function payov_num($value) {
        return number_format((float) $value, 0);
    }
}

if (!function_exists('payov_percent')) {
    function payov_percent($value) {
        return number_format((float) $value, 1) . '%';
    }
}

if (!function_exists('payov_label')) {
    function payov_label($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return 'Not Started';
        }
        $financeMap = [
            'not_sent' => 'Not Sent to Finance',
            'queued' => 'Queued for Finance',
            'sent' => 'Sent to Finance',
            'sent_to_erp' => 'Sent to Finance',
            'processing' => 'Finance Processing',
            'erp_processing' => 'Finance Processing',
            'accepted' => 'Received by Finance',
            'erp_confirmed' => 'Finance Confirmed',
            'completed' => 'Paid',
            'paid' => 'Paid',
            'failed' => 'Finance Failed',
        ];
        $key = strtolower(str_replace(' ', '_', $value));
        if (isset($financeMap[$key])) {
            return $financeMap[$key];
        }
        return ucwords(str_replace('_', ' ', $value));
    }
}

if (!function_exists('payov_month')) {
    function payov_month($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M Y', $ts) : 'Not set';
    }
}

if (!function_exists('payov_date')) {
    function payov_date($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('d M Y', $ts) : 'Not set';
    }
}

if (!function_exists('payov_tone')) {
    function payov_tone($status) {
        $status = (string) $status;
        if (in_array($status, array('ok', 'paid', 'success', 'accepted', 'completed', 'erp_confirmed'), true)) {
            return 'success';
        }
        if (in_array($status, array('calculated', 'locked', 'sent_to_erp', 'queued', 'sent', 'processing', 'erp_processing'), true)) {
            return 'info';
        }
        if (in_array($status, array('warning', 'draft', 'pending', 'not_required', 'not_sent', 'not_started', 'partially_paid', 'reopened'), true)) {
            return 'warning';
        }
        if (in_array($status, array('blocked', 'failed', 'rejected', 'cancelled'), true)) {
            return 'danger';
        }
        return 'muted';
    }
}

$stats = isset($stats) && is_array($stats) ? $stats : array();
$readiness = isset($readiness) && is_array($readiness) ? $readiness : array();
$recentRuns = isset($recentRuns) && is_array($recentRuns) ? $recentRuns : array();
$currentRun = isset($currentRun) && is_array($currentRun) ? $currentRun : array();
$latestRun = !empty($currentRun) ? $currentRun : (isset($latestRun) && is_array($latestRun) ? $latestRun : array());
$latestAnyRun = isset($latestAnyRun) && is_array($latestAnyRun) ? $latestAnyRun : array();
$runStats = isset($runStats) && is_array($runStats) ? $runStats : array();
$departmentSummary = isset($departmentSummary) && is_array($departmentSummary) ? $departmentSummary : array();
$missingSalary = isset($missingSalary) && is_array($missingSalary) ? $missingSalary : array();
$missingAttendance = isset($missingAttendance) && is_array($missingAttendance) ? $missingAttendance : array();
$nextAction = isset($nextAction) && is_array($nextAction) ? $nextAction : array();

$selectedMonth = isset($selectedMonth) ? $selectedMonth : date('Y-m-01');
$selectedMonthLabel = isset($selectedMonthLabel) ? $selectedMonthLabel : date('M Y', strtotime($selectedMonth));
$runStatus = (string) ($latestRun['status'] ?? 'not_started');
$erpStatus = (string) ($latestRun['erp_status'] ?? 'not_sent');
$paymentStatus = (string) ($latestRun['payment_status'] ?? 'pending');
$financeEnabled = !empty($finance_enabled);
$runTone = payov_tone($runStatus);

$actionLabel = (string) ($nextAction['label'] ?? 'Generate payroll draft');
$actionDescription = (string) ($nextAction['description'] ?? 'Prepare salary, attendance and payroll calculation for the selected month.');
$actionTarget = (string) ($nextAction['target'] ?? 'process-payroll');
$payrollSectionMap = array(
    'process-payroll' => 'process',
    'process-payroll-v2' => 'process',
    'payroll-review' => 'process',
    'payroll-records' => 'records',
    'salary-structure' => 'missing',
    'payroll-overview' => 'overview',
);
$actionGo = isset($payrollSectionMap[$actionTarget]) ? $payrollSectionMap[$actionTarget] : 'process';
$actionIcon = (string) ($nextAction['icon'] ?? 'calculator');
$actionTone = (string) ($nextAction['tone'] ?? 'primary');

/* Payroll sections now live in the unified Payroll workspace. */
?>

<section class="erp-page payroll-overview-page" data-payroll-overview-page>
<!-- PAYROLL_OVERVIEW_RUNTIME_V6 -->
    <style>
        .payroll-overview-page,
        .payroll-overview-page * { box-sizing: border-box; }

        .payroll-overview-page {
            --pay-bg: var(--ems-surface);
            --pay-soft: var(--ems-surface-soft);
            --pay-control: var(--ems-control-bg);
            --pay-hover: var(--ems-control-hover-bg);
            --pay-border: var(--ems-border-card);
            --pay-border-light: var(--ems-border-light);
            --pay-border-control: var(--ems-border-control);
            --pay-text: var(--ems-text);
            --pay-deep: var(--ems-text-deep);
            --pay-muted: var(--ems-muted);
            --pay-primary: var(--ems-primary);
            --pay-primary-soft: var(--ems-primary-soft);
            --pay-gradient: var(--ems-primary-gradient);
            --pay-green: var(--ems-green);
            --pay-blue: var(--ems-blue);
            --pay-orange: var(--ems-orange);
            --pay-red: var(--ems-red);
            --pay-purple: var(--ems-purple);
            --pay-cyan: var(--ems-cyan);
            --pay-shadow: var(--ems-shadow-card);
            --pay-shadow-hover: var(--ems-shadow-card-hover);
            --pay-radius-xl: var(--ems-radius-xl);
            --pay-radius-lg: var(--ems-radius-lg);
            --pay-radius-md: var(--ems-radius-md);
            display: grid;
            gap: 18px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--pay-text);
        }

        .payroll-overview-page i[data-lucide],
        .payroll-overview-page svg {
            width: 17px;
            height: 17px;
            stroke-width: 2.25;
            flex: 0 0 auto;
        }

        .payroll-nav { display: none !important; }

        /* Process-Payroll-scale stacked hero (actions BELOW title copy) */
        .payroll-head.payov-hero,
        .payov-hero {
            display: grid !important;
            grid-template-columns: 1fr !important;
            align-items: start !important;
            justify-content: stretch !important;
            gap: 1rem !important;
            flex-wrap: nowrap !important;
            min-width: 0;
            padding: 1.125rem 1.25rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: none;
            font-family: "Outfit", var(--ems-font, system-ui);
        }
        .payov-hero-top { min-width: 0; }
        .payov-hero-copy {
            display: flex !important;
            align-items: flex-start !important;
            gap: 0.875rem !important;
            min-width: 0;
            flex: none !important;
        }
        .payov-hero-copy > div { min-width: 0; }
        .payov-hero-icon {
            width: 2.25rem !important;
            height: 2.25rem !important;
            flex: 0 0 2.25rem !important;
            display: grid;
            place-items: center;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            color: var(--ems-blue);
            box-shadow: none;
        }
        .payov-hero-icon svg,
        .payov-hero-icon i[data-lucide] {
            width: 0.95rem !important;
            height: 0.95rem !important;
        }
        .payov-hero .erp-page-eyebrow {
            display: block;
            margin: 0 0 0.15rem;
            color: var(--ems-muted);
            font-size: 0.6875rem;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .payov-hero .erp-page-title,
        .payov-hero h1 {
            margin: 0 !important;
            color: var(--ems-text-deep) !important;
            font-size: 1.5rem !important;
            line-height: 1.15 !important;
            font-weight: 600 !important;
            letter-spacing: -0.02em !important;
        }
        .payov-hero .erp-page-desc,
        .payov-hero p {
            max-width: 52rem;
            margin: 0.35rem 0 0 !important;
            color: var(--ems-muted) !important;
            font-size: 0.8125rem !important;
            font-weight: 500 !important;
            line-height: 1.45 !important;
        }
        .payov-hero-actions {
            display: flex !important;
            align-items: center;
            justify-content: flex-start !important;
            gap: 0.5rem;
            flex-wrap: wrap;
            width: 100%;
        }
        .payov-hero-actions .payroll-btn,
        .payov-hero-actions .payroll-month {
            min-height: 2.5rem;
            border-radius: 6px;
            box-shadow: none;
        }
        .payov-hero-actions .payroll-btn:hover,
        .payov-hero-actions .payroll-month:hover {
            transform: none;
            box-shadow: none;
        }
        .payov-hero-actions .payroll-btn.primary {
            background: var(--ems-primary);
            border-color: var(--ems-primary);
            color: var(--ems-on-primary);
        }
        .payov-hero-actions .payroll-status {
            min-height: 2.5rem;
            padding: 0 0.7rem;
            border-radius: 6px;
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .payroll-title {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 0;
            flex: 1 1 0;
        }
        .payroll-title-icon {
            width: 48px;
            height: 48px;
            display: grid;
            place-items: center;
            border-radius: 16px;
            background: var(--pay-primary-soft);
            color: var(--pay-primary);
            border: 1px solid var(--pay-border-control);
            box-shadow: var(--pay-shadow);
        }
        .payroll-title h1 {
            margin: 0;
            color: var(--pay-deep);
            font-size: clamp(23px, 2.4vw, 30px);
            line-height: 1.08;
            font-weight: 650;
            letter-spacing: -0.04em;
        }
        .payroll-title p {
            max-width: 620px;
            margin: 6px 0 0;
            color: var(--pay-muted);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.55;
        }
        .payroll-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            flex-wrap: wrap;
        }
        .payroll-btn,
        .payroll-month {
            min-height: 39px;
            padding: 0 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid var(--pay-border-control);
            border-radius: 12px;
            background: var(--pay-bg);
            color: var(--pay-deep);
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: background .16s ease, transform .16s ease, box-shadow .16s ease;
        }
        .payroll-btn:hover,
        .payroll-month:hover { background: var(--pay-hover); transform: translateY(-1px); box-shadow: var(--pay-shadow-hover); }
        .payroll-btn.primary { background: var(--pay-gradient); border-color: transparent; color: var(--ems-surface); }
        .payroll-month input {
            width: 112px;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--pay-deep);
            font: inherit;
            cursor: pointer;
        }

        .payroll-chip,
        .payroll-status {
            --tone-color: var(--pay-muted);
            min-height: 28px;
            padding: 0 9px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 999px;
            border: 1px solid var(--pay-border-control);
            background: var(--pay-soft);
            color: var(--tone-color);
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .payroll-status { min-height: 39px; padding: 0 12px; border-radius: 12px; font-size: 12.5px; }
        .payroll-chip::before,
        .payroll-status::before {
            content: "";
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: currentColor;
        }
        .tone-success { --tone-color: var(--pay-green); }
        .tone-info { --tone-color: var(--pay-blue); }
        .tone-warning { --tone-color: var(--pay-orange); }
        .tone-danger { --tone-color: var(--pay-red); }
        .tone-muted { --tone-color: var(--pay-muted); }

        .action-banner {
            position: relative;
            overflow: hidden;
            display: grid;
            grid-template-columns: 52px minmax(0, 1fr) auto;
            align-items: center;
            gap: 16px;
            padding: 18px;
            border: 1px solid var(--pay-border);
            border-radius: var(--pay-radius-xl);
            background: var(--pay-bg);
            box-shadow: var(--pay-shadow);
        }
        .action-banner::before {
            content: "";
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: var(--pay-gradient);
        }
        .action-ico {
            width: 52px;
            height: 52px;
            display: grid;
            place-items: center;
            border-radius: 16px;
            color: var(--pay-primary);
            background: var(--pay-primary-soft);
            border: 1px solid var(--pay-border-control);
        }
        .action-banner h2 { margin: 0; color: var(--pay-deep); font-size: 15px; font-weight: 650; letter-spacing: -0.02em; }
        .action-banner p { margin: 4px 0 0; color: var(--pay-muted); font-size: 12.5px; font-weight: 500; line-height: 1.5; }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 12px;
        }
        .kpi-card {
            position: relative;
            overflow: hidden;
            min-width: 0;
            padding: 16px;
            border: 1px solid var(--pay-border);
            border-radius: var(--pay-radius-xl);
            background: var(--pay-bg);
            box-shadow: var(--pay-shadow);
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .kpi-card:hover { transform: translateY(-2px); box-shadow: var(--pay-shadow-hover); }
        .kpi-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .kpi-icon {
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: var(--kpi-soft, var(--pay-primary-soft));
            color: var(--kpi-tone, var(--pay-primary));
            border: 1px solid var(--pay-border-control);
        }
        .kpi-label { margin: 12px 0 0; color: var(--pay-muted); font-size: 12px; font-weight: 600; }
        .kpi-value { margin-top: 4px; color: var(--pay-deep); font-size: 24px; line-height: 1; font-weight: 650; letter-spacing: -0.045em; }
        .kpi-note { margin-top: 7px; color: var(--pay-muted); font-size: 11.5px; font-weight: 500; line-height: 1.4; }

        .overview-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(340px, .75fr);
            gap: 14px;
            align-items: start;
        }
        .panel {
            min-width: 0;
            border: 1px solid var(--pay-border);
            border-radius: var(--pay-radius-xl);
            background: var(--pay-bg);
            box-shadow: var(--pay-shadow);
            overflow: hidden;
        }
        .panel-head {
            min-height: 58px;
            padding: 15px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--pay-border-light);
        }
        .panel-title { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .panel-title span {
            width: 32px;
            height: 32px;
            display: grid;
            place-items: center;
            border-radius: 11px;
            color: var(--panel-tone, var(--pay-primary));
            background: var(--pay-soft);
            border: 1px solid var(--pay-border-control);
        }
        .panel-title h2 { margin: 0; color: var(--pay-deep); font-size: 14px; font-weight: 650; letter-spacing: -0.02em; }
        .panel-body { padding: 16px; }

        .readiness-list { display: grid; gap: 10px; }
        .ready-row {
            display: grid;
            grid-template-columns: 38px minmax(0, 1fr) auto;
            gap: 11px;
            align-items: center;
            padding: 12px;
            border: 1px solid var(--pay-border-light);
            border-radius: 14px;
            background: var(--pay-soft);
        }
        .ready-ico {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            color: var(--tone-color, var(--pay-primary));
            background: var(--pay-bg);
            border: 1px solid var(--pay-border-control);
        }
        .ready-row strong { display: block; color: var(--pay-deep); font-size: 13px; font-weight: 650; }
        .ready-row small { display: block; margin-top: 3px; color: var(--pay-muted); font-size: 11.5px; font-weight: 500; line-height: 1.4; }

        .amount-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .amount-box {
            min-width: 0;
            padding: 13px;
            border: 1px solid var(--pay-border-light);
            border-radius: 14px;
            background: var(--pay-soft);
        }
        .amount-box span { display: block; color: var(--pay-muted); font-size: 11.5px; font-weight: 600; }
        .amount-box strong { display: block; margin-top: 5px; color: var(--pay-deep); font-size: 16px; font-weight: 650; letter-spacing: -0.02em; }

        .run-meta { display: grid; gap: 9px; margin-top: 12px; }
        .meta-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px 0; border-bottom: 1px solid var(--pay-border-light); }
        .meta-row:last-child { border-bottom: 0; }
        .meta-row span { color: var(--pay-muted); font-size: 12px; font-weight: 600; }
        .meta-row strong { color: var(--pay-deep); font-size: 12.5px; font-weight: 650; text-align: right; }

        .dept-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .dept-card { padding: 13px; border: 1px solid var(--pay-border-light); border-radius: 14px; background: var(--pay-soft); min-width: 0; }
        .dept-card strong { display: block; overflow: hidden; color: var(--pay-deep); font-size: 12.5px; font-weight: 650; white-space: nowrap; text-overflow: ellipsis; }
        .dept-card small { display: block; margin-top: 5px; color: var(--pay-muted); font-size: 11.5px; font-weight: 500; }
        .progress {
            height: 7px;
            margin-top: 10px;
            overflow: hidden;
            border-radius: 999px;
            background: var(--pay-bg);
            border: 1px solid var(--pay-border-light);
        }
        .progress > span { display: block; height: 100%; width: var(--w, 0%); background: var(--pay-gradient); border-radius: inherit; }

        .warn-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .warn-list { display: grid; gap: 9px; }
        .person-row { display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid var(--pay-border-light); border-radius: 8px; background: var(--pay-soft); }
        .person-row > div { flex: 1; min-width: 0; }
        .person-row .payroll-btn { margin-left: auto; flex: 0 0 auto; }
        .avatar { width: 34px; height: 34px; display: grid; place-items: center; flex: 0 0 auto; border-radius: 12px; color: var(--pay-primary); background: var(--pay-primary-soft); font-size: 13px; font-weight: 650; }
        .person-row strong { display: block; color: var(--pay-deep); font-size: 12.5px; font-weight: 650; }
        .person-row small { display: block; margin-top: 2px; color: var(--pay-muted); font-size: 11px; font-weight: 500; }
        .empty-state { padding: 18px; text-align: center; color: var(--pay-muted); font-size: 12.5px; font-weight: 500; border: 1px dashed var(--pay-border-control); border-radius: 14px; background: var(--pay-soft); }

        .table-wrap { width: 100%; max-width: 100%; overflow-x: auto; }
        .payroll-table { width: 100%; border-collapse: collapse; min-width: 980px; }
        .payroll-table th,
        .payroll-table td { padding: 13px 14px; border-bottom: 1px solid var(--pay-border-light); text-align: left; vertical-align: middle; }
        .payroll-table th { color: var(--pay-muted); font-size: 11px; font-weight: 650; text-transform: uppercase; letter-spacing: .04em; background: var(--pay-soft); }
        .payroll-table td { color: var(--pay-text); font-size: 12.5px; font-weight: 500; }
        .payroll-table tr:hover td { background: var(--pay-soft); }
        .table-main { color: var(--pay-deep); font-weight: 650; }
        .table-sub { display: block; margin-top: 3px; color: var(--pay-muted); font-size: 11px; font-weight: 500; }

        @media (max-width: 1380px) {
            .kpi-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .overview-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 920px) {
            .payroll-head { flex-direction: column; flex-wrap: wrap; }
            .payroll-actions { width: 100%; justify-content: stretch; }
            .payroll-actions .payroll-btn,
            .payroll-actions .payroll-month,
            .payroll-actions .payroll-status { flex: 1 1 auto; }
            .action-banner { grid-template-columns: 52px minmax(0, 1fr); }
            .action-banner .payroll-btn { grid-column: 1 / -1; }
            .dept-grid, .warn-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .kpi-grid, .amount-grid { grid-template-columns: 1fr; }
            .ready-row { grid-template-columns: 38px minmax(0, 1fr); }
            .ready-row .payroll-chip { grid-column: 2; justify-self: start; }
            .panel-head { align-items: flex-start; flex-direction: column; }
        }


        /* =========================================================
           UI refinement patch — ERP preference alignment
           Scope: Payroll Overview only
           ========================================================= */
        .payroll-overview-page {
            --pay-radius-xs: 5px;
            --pay-radius-sm: 6px;
            --pay-radius-md: 8px;
            --pay-radius-xl: 8px;
            --pay-radius-lg: 8px;
            font-family: "Outfit", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            overflow-x: hidden;
        }

        .payroll-overview-page :where(h1, h2, h3, .kpi-value, .amount-box strong, .table-main, .meta-row strong) {
            font-weight: 600 !important;
        }

        .payroll-overview-page :where(.payroll-nav, .action-banner, .kpi-card, .panel, .dept-card, .amount-box, .person-row, .empty-state) {
            border-radius: var(--pay-radius-md) !important;
        }

        .payroll-overview-page :where(.payroll-title-icon, .action-ico, .kpi-icon, .panel-title span, .ready-ico, .avatar) {
            border-radius: var(--pay-radius-md) !important;
        }

        .payroll-overview-page :where(.payroll-btn, .payroll-month, .payroll-status) {
            border-radius: var(--pay-radius-sm) !important;
        }

        .payroll-overview-page :where(.payroll-chip) {
            border-radius: var(--pay-radius-xs) !important;
        }

        .payroll-overview-page :where(.progress) {
            border-radius: var(--pay-radius-xs) !important;
        }

        .payroll-overview-page :where(.payroll-head, .action-banner, .overview-grid, .warn-grid) {
            min-width: 0;
        }

        .overview-grid,
        .warn-grid {
            align-items: stretch;
        }

        .overview-grid > .panel,
        .warn-grid > .panel,
        .panel {
            min-height: 0;
        }

        .panel {
            display: flex;
            flex-direction: column;
        }

        .panel-body {
            min-height: 0;
        }

        .readiness-list,
        .warn-list {
            max-height: 340px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .dept-grid {
            max-height: 330px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .table-wrap {
            max-height: 380px;
            overflow: auto;
        }

        .payroll-table {
            min-width: 760px;
        }

        @media (max-width: 920px) {
            .payroll-head.payov-hero,
            .payov-hero {
                display: grid !important;
                grid-template-columns: 1fr !important;
            }
            .payroll-head {
                align-items: flex-start;
            }
            .payroll-actions,
            .payov-hero-actions {
                width: 100%;
                justify-content: flex-start;
            }
            .payov-hero-actions .payroll-btn,
            .payov-hero-actions .payroll-month,
            .payov-hero-actions .payroll-status {
                flex: 1 1 auto;
            }
            .payroll-table {
                min-width: 700px;
            }
        }

        @media (max-width: 640px) {
            .payov-hero-actions {
                display: grid !important;
                grid-template-columns: 1fr;
            }
            .payov-hero-actions .payroll-btn,
            .payov-hero-actions .payroll-month,
            .payov-hero-actions .payroll-status {
                width: 100%;
                justify-content: center;
            }
            .payroll-overview-page {
                gap: 14px;
            }
            .payroll-nav {
                width: 100%;
                padding: 5px;
            }
            .payroll-nav a {
                min-height: 34px;
                padding: 0 10px;
                font-size: 12px;
                border-radius: var(--pay-radius-sm) !important;
            }
            .payroll-head {
                display: grid;
                gap: 12px;
            }
            .payroll-title {
                align-items: flex-start;
            }
            .payroll-title h1 {
                font-size: 21px;
            }
            .payroll-actions {
                display: grid;
                grid-template-columns: 1fr;
            }
            .payroll-btn,
            .payroll-month {
                width: 100%;
                justify-content: center;
            }
            .action-banner {
                padding: 14px;
            }
            .readiness-list,
            .warn-list,
            .dept-grid {
                max-height: 300px;
            }
        }

    </style>

    <header class="erp-page-hero payroll-head payov-hero">
        <div class="payov-hero-top">
            <div class="erp-page-hero-copy payov-hero-copy">
                <span class="payov-hero-icon"><i data-lucide="calculator"></i></span>
                <div>
                    <span class="erp-page-eyebrow">Payroll</span>
                    <h1 class="erp-page-title">Payroll Overview</h1>
                    <p class="erp-page-desc"><?= $financeEnabled ? 'Control dashboard for salary readiness, attendance readiness, payroll draft status, Finance handoff and payment tracking.' : 'Control dashboard for salary readiness, attendance readiness, payroll draft status and payment completion.'; ?></p>
                </div>
            </div>
        </div>
        <div class="payroll-actions payov-hero-actions">
            <label class="payroll-month" title="Select payroll month">
                <i data-lucide="calendar-days"></i>
                <input type="month" data-payroll-month value="<?= esc(substr($selectedMonth, 0, 7)); ?>" aria-label="Select payroll month">
            </label>
            <span class="payroll-status tone-<?= esc($runTone); ?>"><?= esc(payov_label($runStatus)); ?></span>
            <a class="payroll-btn" href="#payroll-missing-salary" data-payroll-go="missing"><i data-lucide="wallet-cards"></i> Salary Setup</a>
            <a class="payroll-btn primary" href="#payroll" data-payroll-go="process"><i data-lucide="calculator"></i> Process Payroll</a>
        </div>
    </header>

    <section class="action-banner">
        <span class="action-ico"><i data-lucide="<?= esc($actionIcon); ?>"></i></span>
        <div>
            <h2><?= esc($actionLabel); ?></h2>
            <p><?= esc($actionDescription); ?></p>
        </div>
        <a class="payroll-btn primary" href="#payroll" data-payroll-go="<?= esc($actionGo); ?>"><i data-lucide="arrow-right"></i> Continue</a>
    </section>

    <section class="kpi-grid" aria-label="Payroll summary">
        <article class="kpi-card" style="--kpi-tone:var(--pay-primary);--kpi-soft:var(--pay-primary-soft)">
            <div class="kpi-top"><span class="payroll-chip tone-info"><?= esc($selectedMonthLabel); ?></span><span class="kpi-icon"><i data-lucide="users-round"></i></span></div>
            <div class="kpi-label">Active Employees</div>
            <div class="kpi-value"><?= payov_num($stats['active_employees'] ?? 0); ?></div>
            <div class="kpi-note">Eligible employee records for this payroll month.</div>
        </article>
        <article class="kpi-card" style="--kpi-tone:var(--pay-green);--kpi-soft:var(--ems-primary-soft)">
            <div class="kpi-top"><span class="payroll-chip tone-<?= ((int)($stats['pending_salary'] ?? 0) > 0) ? 'warning' : 'success'; ?>"><?= payov_percent($stats['salary_coverage'] ?? 0); ?></span><span class="kpi-icon"><i data-lucide="wallet-cards"></i></span></div>
            <div class="kpi-label">Salary Ready</div>
            <div class="kpi-value"><?= payov_num($stats['assigned_salary'] ?? 0); ?></div>
            <div class="kpi-note"><?= payov_num($stats['pending_salary'] ?? 0); ?> pending salary setup.</div>
        </article>
        <article class="kpi-card" style="--kpi-tone:var(--pay-blue);--kpi-soft:var(--pay-soft)">
            <div class="kpi-top"><span class="payroll-chip tone-<?= ((int)($stats['pending_attendance'] ?? 0) > 0) ? 'warning' : 'success'; ?>"><?= payov_percent($stats['attendance_coverage'] ?? 0); ?></span><span class="kpi-icon"><i data-lucide="calendar-check"></i></span></div>
            <div class="kpi-label">Attendance Ready</div>
            <div class="kpi-value"><?= payov_num($stats['attendance_ready'] ?? 0); ?></div>
            <div class="kpi-note"><?= payov_num($stats['pending_attendance'] ?? 0); ?> missing monthly summary.</div>
        </article>
        <article class="kpi-card" style="--kpi-tone:var(--pay-purple);--kpi-soft:var(--pay-soft)">
            <div class="kpi-top"><span class="payroll-chip tone-muted">Gross</span><span class="kpi-icon"><i data-lucide="indian-rupee"></i></span></div>
            <div class="kpi-label">Monthly Gross</div>
            <div class="kpi-value"><?= payov_money($stats['monthly_gross_total'] ?? 0); ?></div>
            <div class="kpi-note">From active salary structures.</div>
        </article>
        <article class="kpi-card" style="--kpi-tone:var(--pay-orange);--kpi-soft:var(--pay-soft)">
            <div class="kpi-top"><span class="payroll-chip tone-warning">Run</span><span class="kpi-icon"><i data-lucide="receipt-text"></i></span></div>
            <div class="kpi-label">Current Net</div>
            <div class="kpi-value"><?= payov_money($runStats['net_payable_total'] ?? ($latestRun['net_payable_total'] ?? 0)); ?></div>
            <div class="kpi-note"><?= !empty($latestRun) ? esc($latestRun['payroll_code'] ?? ($latestRun['run_code'] ?? 'Payroll Run')) : 'No run generated.'; ?></div>
        </article>
        <article class="kpi-card" style="--kpi-tone:var(--pay-cyan);--kpi-soft:var(--pay-soft)">
            <div class="kpi-top"><span class="payroll-chip tone-success"><?= payov_num($stats['runs_this_year'] ?? 0); ?> runs</span><span class="kpi-icon"><i data-lucide="history"></i></span></div>
            <div class="kpi-label">Year Net</div>
            <div class="kpi-value"><?= payov_money($stats['net_this_year'] ?? 0); ?></div>
            <div class="kpi-note">Total payable value for <?= esc(substr($selectedMonth, 0, 4)); ?>.</div>
        </article>
    </section>

    <section class="overview-grid">
        <article class="panel">
            <div class="panel-head">
                <div class="panel-title" style="--panel-tone:var(--pay-primary)"><span><i data-lucide="shield-check"></i></span><h2>Payroll Readiness</h2></div>
                <span class="payroll-chip tone-<?= ((int)($stats['pending_salary'] ?? 0) + (int)($stats['pending_attendance'] ?? 0) > 0) ? 'warning' : 'success'; ?>">
                    <?= ((int)($stats['pending_salary'] ?? 0) + (int)($stats['pending_attendance'] ?? 0) > 0) ? 'Needs attention' : 'Ready'; ?>
                </span>
            </div>
            <div class="panel-body">
                <div class="readiness-list">
                    <?php foreach ($readiness as $item):
                        $tone = payov_tone($item['status'] ?? 'muted');
                    ?>
                        <div class="ready-row tone-<?= esc($tone); ?>">
                            <span class="ready-ico"><i data-lucide="<?= $tone === 'success' ? 'check' : ($tone === 'danger' ? 'x' : 'alert-circle'); ?>"></i></span>
                            <div>
                                <strong><?= esc($item['label'] ?? 'Readiness'); ?> · <?= esc((string)($item['value'] ?? '')); ?></strong>
                                <small><?= esc($item['note'] ?? ''); ?></small>
                            </div>
                            <span class="payroll-chip tone-<?= esc($tone); ?>"><?= esc(payov_label($item['status'] ?? '')); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>

        <aside class="panel">
            <div class="panel-head">
                <div class="panel-title" style="--panel-tone:var(--pay-blue)"><span><i data-lucide="send"></i></span><h2>Selected Month Run</h2></div>
                <span class="payroll-chip tone-<?= esc(payov_tone($runStatus)); ?>"><?= esc(payov_label($runStatus)); ?></span>
            </div>
            <div class="panel-body">
                <?php if (!empty($latestRun)): ?>
                    <div class="amount-grid">
                        <div class="amount-box"><span>Gross</span><strong><?= payov_money($latestRun['gross_total'] ?? ($runStats['gross_total'] ?? 0)); ?></strong></div>
                        <div class="amount-box"><span>Deductions</span><strong><?= payov_money($latestRun['deductions_total'] ?? ($latestRun['deduction_total'] ?? ($runStats['deduction_total'] ?? 0))); ?></strong></div>
                        <div class="amount-box"><span>Employer Cost</span><strong><?= payov_money($latestRun['employer_contributions_total'] ?? ($latestRun['employer_contribution_total'] ?? ($runStats['employer_contribution_total'] ?? 0))); ?></strong></div>
                        <div class="amount-box"><span>Net Payable</span><strong><?= payov_money($latestRun['net_payable_total'] ?? ($runStats['net_payable_total'] ?? 0)); ?></strong></div>
                    </div>
                    <div class="run-meta">
                        <div class="meta-row"><span>Run Code</span><strong><?= esc($latestRun['payroll_code'] ?? ($latestRun['run_code'] ?? 'Not set')); ?></strong></div>
                        <div class="meta-row"><span>Payroll Month</span><strong><?= esc(payov_month($latestRun['payroll_month'] ?? $selectedMonth)); ?></strong></div>
                        <div class="meta-row"><span>Salary Date</span><strong><?= esc(payov_date($latestRun['salary_date'] ?? '')); ?></strong></div>
                        <?php if ($financeEnabled): ?><div class="meta-row"><span>Finance Status</span><strong><?= esc(payov_label($erpStatus)); ?></strong></div><?php else: ?><div class="meta-row"><span>Payment Workflow</span><strong>Standalone HRMS</strong></div><?php endif; ?>
                        <div class="meta-row"><span>Payment</span><strong><?= esc(payov_label($paymentStatus)); ?></strong></div>
                    </div>
                <?php else: ?>
                    <div class="empty-state">No payroll run is available for <?= esc($selectedMonthLabel); ?>.</div>
                    <?php if (!empty($latestAnyRun)): ?>
                        <div class="run-meta">
                            <div class="meta-row"><span>Latest available run</span><strong><?= esc(payov_month($latestAnyRun['payroll_month'] ?? '')); ?></strong></div>
                            <div class="meta-row"><span>Status</span><strong><?= esc(payov_label($latestAnyRun['status'] ?? '')); ?></strong></div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </aside>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div class="panel-title" style="--panel-tone:var(--pay-purple)"><span><i data-lucide="building-2"></i></span><h2>Department Readiness</h2></div>
            <span class="payroll-chip tone-info"><?= count($departmentSummary); ?> departments</span>
        </div>
        <div class="panel-body">
            <?php if (!empty($departmentSummary)): ?>
                <div class="dept-grid">
                    <?php foreach ($departmentSummary as $dept):
                        $empCount = max(1, (int)($dept['employee_count'] ?? 0));
                        $readyCount = min((int)($dept['salary_ready'] ?? 0), (int)($dept['attendance_ready'] ?? 0));
                        $width = max(0, min(100, round(($readyCount / $empCount) * 100)));
                    ?>
                        <div class="dept-card">
                            <strong><?= esc($dept['department_name'] ?? 'Department'); ?></strong>
                            <small><?= (int)($dept['salary_ready'] ?? 0); ?>/<?= (int)($dept['employee_count'] ?? 0); ?> salary · <?= (int)($dept['attendance_ready'] ?? 0); ?>/<?= (int)($dept['employee_count'] ?? 0); ?> attendance</small>
                            <div class="progress"><span style="--w:<?= (int)$width; ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">No department readiness data available.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="warn-grid">
        <article class="panel" id="payroll-missing-salary">
            <div class="panel-head"><div class="panel-title" style="--panel-tone:var(--pay-orange)"><span><i data-lucide="wallet-cards"></i></span><h2>Missing Salary Setup</h2></div><span class="payroll-chip tone-warning"><?= count($missingSalary); ?> shown</span></div>
            <div class="panel-body">
                <?php if (!empty($missingSalary)): ?>
                    <div class="warn-list">
                        <?php foreach ($missingSalary as $row): ?>
                            <div class="person-row"><span class="avatar"><?= esc(strtoupper(substr((string)($row['display_name'] ?? 'E'), 0, 1))); ?></span><div><strong><?= esc($row['display_name'] ?? 'Employee'); ?></strong><small><?= esc($row['employee_code'] ?? ''); ?> · <?= esc($row['department_name'] ?? 'No department'); ?></small></div><button type="button" class="payroll-btn" data-open-employee-salary="<?= (int) ($row['id'] ?? 0); ?>">Open salary setup</button></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">All active employees have salary structures.</div>
                <?php endif; ?>
            </div>
        </article>
        <article class="panel">
            <div class="panel-head"><div class="panel-title" style="--panel-tone:var(--pay-blue)"><span><i data-lucide="calendar-check"></i></span><h2>Missing Attendance Summary</h2></div><span class="payroll-chip tone-warning"><?= count($missingAttendance); ?> shown</span></div>
            <div class="panel-body">
                <?php if (!empty($missingAttendance)): ?>
                    <div class="warn-list">
                        <?php foreach ($missingAttendance as $row): ?>
                            <div class="person-row"><span class="avatar"><?= esc(strtoupper(substr((string)($row['display_name'] ?? 'E'), 0, 1))); ?></span><div><strong><?= esc($row['display_name'] ?? 'Employee'); ?></strong><small><?= esc($row['employee_code'] ?? ''); ?> · <?= esc($row['department_name'] ?? 'No department'); ?></small></div></div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">Monthly attendance summary is ready for all active employees.</div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div class="panel-title" style="--panel-tone:var(--pay-cyan)"><span><i data-lucide="history"></i></span><h2>Recent Payroll Runs</h2></div>
            <a class="payroll-btn" href="#payroll-records"><i data-lucide="history"></i> All Records</a>
        </div>
        <div class="table-wrap">
            <table class="payroll-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Run</th>
                        <th>Employees</th>
                        <th>Gross</th>
                        <th>Deductions</th>
                        <th>Net</th>
                        <th>Status</th>
                        <?php if ($financeEnabled): ?><th>Finance</th><?php endif; ?>
                        <th>Payment</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentRuns as $run): ?>
                        <tr>
                            <td><span class="table-main"><?= esc(payov_month($run['payroll_month'] ?? '')); ?></span><span class="table-sub"><?= esc(payov_date($run['salary_date'] ?? '')); ?></span></td>
                            <td><span class="table-main"><?= esc($run['payroll_code'] ?? ($run['run_code'] ?? 'Run')); ?></span></td>
                            <td><?= (int)($run['total_employees'] ?? 0); ?></td>
                            <td><?= payov_money($run['gross_total'] ?? 0); ?></td>
                            <td><?= payov_money($run['deductions_total'] ?? ($run['deduction_total'] ?? 0)); ?></td>
                            <td><span class="table-main"><?= payov_money($run['net_payable_total'] ?? 0); ?></span></td>
                            <td><span class="payroll-chip tone-<?= esc(payov_tone($run['status'] ?? '')); ?>"><?= esc(payov_label($run['status'] ?? '')); ?></span></td>
                            <?php if ($financeEnabled): ?><td><span class="payroll-chip tone-<?= esc(payov_tone($run['erp_status'] ?? '')); ?>"><?= esc(payov_label($run['erp_status'] ?? '')); ?></span></td><?php endif; ?>
                            <td><span class="payroll-chip tone-<?= esc(payov_tone($run['payment_status'] ?? '')); ?>"><?= esc(payov_label($run['payment_status'] ?? '')); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($recentRuns)): ?>
                        <tr><td colspan="<?= $financeEnabled ? 9 : 8; ?>"><div class="empty-state">No payroll runs found yet.</div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <script>
        (function () {
            if (window.lucide) { window.lucide.createIcons(); }

            var page = document.querySelector('[data-payroll-overview-page]');
            if (!page) return;

            page.addEventListener('click', function (event) {
                var salary = event.target.closest('[data-open-employee-salary]');
                if (!salary) return;
                event.preventDefault();
                var employeeId = salary.getAttribute('data-open-employee-salary') || '';
                if (!employeeId || employeeId === '0') return;
                try { sessionStorage.setItem('hrms_employee_open_tab', 'salary'); } catch (err) {}
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.navigate === 'function') {
                    window.HRMS_ADMIN.navigate('employee-details', { employee_id: employeeId });
                }
            });

            var monthInput = page.querySelector('[data-payroll-month]');
            if (monthInput) {
                monthInput.addEventListener('change', function () {
                    if (!this.value) return;
                    var month = this.value + '-01';
                    if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                        window.HRMS_ADMIN.renderCurrentRoute({ month: month });
                        return;
                    }
                    var base = window.location.href.split('?')[0];
                    window.location.href = base + '?month=' + encodeURIComponent(month);
                });
            }
        })();
    </script>
</section>