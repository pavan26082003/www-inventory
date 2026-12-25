<?php
/**
 * HRMS Payroll Records partial
 * File: app/Views/Hrms/pages/payroll-records.php
 * PHP 7.4.33 compatible.
 */

if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('hrms_record_money')) {
    function hrms_record_money($value) {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('hrms_record_label')) {
    function hrms_record_label($value) {
        $value = trim((string) $value);
        return $value === '' ? 'Not set' : ucwords(str_replace('_', ' ', $value));
    }
}

if (!function_exists('hrms_record_month')) {
    function hrms_record_month($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M Y', $ts) : 'Not set';
    }
}

if (!function_exists('hrms_record_date')) {
    function hrms_record_date($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M d, Y', $ts) : 'Not set';
    }
}

if (!function_exists('hrms_record_datetime')) {
    function hrms_record_datetime($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('M d, Y h:i A', $ts) : 'Not set';
    }
}

if (!function_exists('hrms_record_site_url')) {
    function hrms_record_site_url($path) {
        if (function_exists('site_url')) {
            return site_url($path);
        }
        return '/index.php/' . ltrim((string) $path, '/');
    }
}

if (!function_exists('hrms_record_tone')) {
    function hrms_record_tone($status) {
        $status = strtolower((string) $status);
        if (in_array($status, ['paid', 'released', 'completed', 'success', 'accepted'], true)) {
            return 'green';
        }
        if (in_array($status, ['partially_paid', 'partial', 'generated', 'locked', 'calculated'], true)) {
            return 'blue';
        }
        if (in_array($status, ['pending', 'draft', 'not_sent', 'not_required'], true)) {
            return 'orange';
        }
        if (in_array($status, ['failed', 'rejected', 'cancelled'], true)) {
            return 'red';
        }
        return 'muted';
    }
}

$runs = isset($runs) && is_array($runs) ? $runs : [];
$selectedRun = isset($selectedRun) && is_array($selectedRun) ? $selectedRun : [];
$items = isset($items) && is_array($items) ? $items : [];
$payslips = isset($payslips) && is_array($payslips) ? $payslips : [];
$exports = isset($exports) && is_array($exports) ? $exports : [];
$stats = isset($stats) && is_array($stats) ? $stats : [];
$ui = isset($ui_workflow) && is_array($ui_workflow) ? $ui_workflow : [];
$financeExport = isset($finance_export) && is_array($finance_export) ? $finance_export : [];
$financeEnabled = !empty($finance_enabled) || !empty($ui['finance_enabled']);

$activePayrollSlug = 'payroll-records';
$payrollNav = [
    ['label' => 'Overview', 'slug' => 'payroll-overview', 'icon' => 'layout-dashboard'],
    ['label' => 'Salary Structure', 'slug' => 'salary-structure', 'icon' => 'wallet-cards'],
    ['label' => 'Process Payroll', 'slug' => 'process-payroll', 'icon' => 'calculator'],
    ['label' => 'Review', 'slug' => 'payroll-review', 'icon' => 'badge-check'],
    ['label' => 'Records', 'slug' => 'payroll-records', 'icon' => 'history'],
];

$selectedRunId = (int) ($selectedRun['id'] ?? 0);
$selectedRunCode = $selectedRun['run_code'] ?? $selectedRun['payroll_code'] ?? ('RUN-' . $selectedRunId);
$selectedPaymentStatus = strtolower(trim((string) ($selectedRun['payment_status'] ?? 'pending')));
$canGeneratePayslips = !empty($ui['can_generate_payslips']);
$canReleasePayslips = !empty($ui['can_release_payslips']);
$financeRequestNo = (string) ($ui['finance_request_no'] ?? $financeExport['finance_request_no'] ?? $financeExport['request_no'] ?? '');
$showFinanceRef = !empty($ui['show_finance_request_no']) && $financeRequestNo !== '';
$paidPayslips = 0;
$releasedPayslips = 0;
foreach ($payslips as $payslip) {
    if (($payslip['status'] ?? '') === 'released') {
        $releasedPayslips++;
    }
    if (in_array(($payslip['payment_status'] ?? ''), ['paid', 'partially_paid'], true)) {
        $paidPayslips++;
    }
}

$endpoints = [
    'details' => hrms_record_site_url('hrms/admin/payroll/run-details/'),
    'generatePayslips' => hrms_record_site_url('hrms/admin/payroll/generate-payslips'),
    'releasePayslips' => hrms_record_site_url('hrms/admin/payroll/release-payslips'),
    'payslipDetails' => hrms_record_site_url('hrms/admin/payroll/payslip-details/'),
];
?>

<section class="payroll-records-page"
         data-records-page
         data-selected-run-id="<?= (int) $selectedRunId; ?>"
         data-finance-enabled="<?= $financeEnabled ? '1' : '0'; ?>"
         data-endpoints='<?= esc(json_encode($endpoints)); ?>'>
    <style>
        .payroll-records-page,
        .payroll-records-page * { box-sizing: border-box; }

        .payroll-records-page {
            --rec-surface: var(--ems-surface);
            --rec-soft: var(--ems-surface-soft);
            --rec-control: var(--ems-control-bg);
            --rec-control-hover: var(--ems-control-hover-bg);
            --rec-border: var(--ems-border-card);
            --rec-border-soft: var(--ems-border-soft);
            --rec-border-light: var(--ems-border-light);
            --rec-border-control: var(--ems-border-control);
            --rec-border-hover: var(--ems-border-control-hover);
            --rec-text: var(--ems-text);
            --rec-deep: var(--ems-text-deep);
            --rec-muted: var(--ems-muted);
            --rec-primary: var(--ems-primary);
            --rec-primary-soft: var(--ems-primary-soft);
            --rec-primary-gradient: var(--ems-primary-gradient);
            --rec-green: var(--ems-green);
            --rec-blue: var(--ems-blue);
            --rec-orange: var(--ems-orange);
            --rec-red: var(--ems-red);
            --rec-purple: var(--ems-purple);
            --rec-shadow: var(--ems-shadow-card);
            --rec-shadow-hover: var(--ems-shadow-card-hover);
            --rec-focus: var(--ems-shadow-focus);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            color: var(--rec-text);
        }

        .payroll-records-page i[data-lucide],
        .payroll-records-page svg {
            width: 17px;
            height: 17px;
            stroke-width: 2.25;
            flex: 0 0 auto;
        }

        .records-shell {
            display: grid;
            gap: 18px;
            width: 100%;
            max-width: 100%;
            min-width: 0;
        }

        /* Payroll top navigation aligned with payroll-overview.php */
        .payroll-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            border: 1px solid var(--rec-border);
            border-radius: 8px;
            background: var(--rec-soft);
            box-shadow: var(--rec-shadow);
            overflow-x: auto;
            scrollbar-width: none;
        }
        .payroll-nav::-webkit-scrollbar { display: none; }
        .payroll-nav a {
            min-height: 38px;
            padding: 0 13px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border-radius: 6px;
            color: var(--rec-muted);
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            transition: background .16s ease, color .16s ease, transform .16s ease;
        }
        .payroll-nav a:hover { background: var(--rec-control-hover); color: var(--rec-deep); transform: translateY(-1px); }
        .payroll-nav a.active { background: var(--rec-surface); color: var(--rec-primary); box-shadow: var(--rec-shadow); }
        .payroll-nav a i[data-lucide] { width: 15px; height: 15px; }

        .records-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 4px 0 2px;
            min-width: 0;
        }

        .records-title {
            display: flex;
            align-items: center;
            gap: 15px;
            min-width: 0;
        }

        .records-icon {
            width: 58px;
            height: 58px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--rec-primary);
            background: color-mix(in srgb, var(--rec-primary) 10%, var(--rec-surface));
            border: 1px solid color-mix(in srgb, var(--rec-primary) 18%, var(--rec-border));
            flex: 0 0 auto;
        }

        .records-icon svg { width: 26px; height: 26px; }

        .records-title h2 {
            margin: 0;
            color: var(--rec-deep);
            font-size: clamp(24px, 2.1vw, 32px);
            font-weight: 650;
            letter-spacing: -.035em;
            line-height: 1.05;
        }

        .records-title p {
            margin: 7px 0 0;
            color: var(--rec-muted);
            font-size: 13.5px;
            font-weight: 550;
            line-height: 1.45;
        }

        .records-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 10px;
            min-width: 0;
        }

        .records-btn {
            min-height: 44px;
            border: 1px solid var(--rec-border-control);
            border-radius: 6px;
            background: var(--rec-surface);
            color: var(--rec-deep);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 0 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            white-space: nowrap;
            transition: background .18s ease, color .18s ease, border-color .18s ease, transform .18s ease;
        }

        .records-btn:hover {
            transform: translateY(-1px);
            color: var(--rec-primary);
            background: var(--rec-control-hover);
            border-color: var(--rec-border-hover);
        }

        .records-btn.primary {
            color: var(--ems-surface);
            border-color: transparent;
            background: var(--rec-primary-gradient);
            box-shadow: var(--ems-shadow-pro);
        }

        .records-btn.soft {
            color: var(--rec-primary);
            background: color-mix(in srgb, var(--rec-primary) 9%, var(--rec-surface));
            border-color: color-mix(in srgb, var(--rec-primary) 16%, var(--rec-border));
        }

        .records-stats {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 14px;
            min-width: 0;
        }

        .records-stat {
            min-width: 0;
            min-height: 112px;
            padding: 17px;
            border: 1px solid var(--rec-border);
            border-radius: 8px;
            background: var(--rec-surface);
            box-shadow: var(--rec-shadow);
            display: grid;
            align-content: space-between;
            gap: 9px;
        }

        .records-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            color: var(--rec-muted);
            font-size: 12px;
            font-weight: 600;
        }

        .records-stat-icon {
            width: 36px;
            height: 36px;
            border-radius: 6px;
            display: grid;
            place-items: center;
            color: var(--tone, var(--rec-primary));
            background: color-mix(in srgb, var(--tone, var(--rec-primary)) 10%, var(--rec-surface));
            border: 1px solid color-mix(in srgb, var(--tone, var(--rec-primary)) 16%, var(--rec-border));
        }

        .records-stat strong {
            display: block;
            color: var(--rec-deep);
            font-size: clamp(20px, 1.7vw, 28px);
            font-weight: 650;
            letter-spacing: -.04em;
            line-height: 1;
            overflow-wrap: anywhere;
        }

        .records-stat small {
            color: var(--rec-muted);
            font-size: 11.5px;
            font-weight: 550;
        }

        .records-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.22fr) minmax(320px, .78fr);
            gap: 16px;
            align-items: start;
            min-width: 0;
        }

        .records-main,
        .records-side {
            display: grid;
            gap: 16px;
            min-width: 0;
        }

        .records-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid var(--rec-border);
            border-radius: 8px;
            background: var(--rec-surface);
            box-shadow: var(--rec-shadow);
        }

        .records-card-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 16px 18px;
            border-bottom: 1px solid var(--rec-border-light);
        }

        .records-card-title {
            margin: 0;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--rec-deep);
            font-size: 15px;
            font-weight: 650;
            letter-spacing: -.015em;
        }

        .records-card-note {
            margin: 5px 0 0;
            color: var(--rec-muted);
            font-size: 12.5px;
            font-weight: 550;
            line-height: 1.45;
        }

        .records-card-body { padding: 16px 18px; }

        .records-search-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(140px, .36fr);
            gap: 10px;
            margin-bottom: 12px;
            min-width: 0;
        }

        .records-input,
        .records-select {
            width: 100%;
            min-width: 0;
            min-height: 42px;
            border: 1px solid var(--rec-border-control);
            border-radius: 6px;
            background: var(--rec-control);
            color: var(--rec-deep);
            padding: 0 12px;
            font-size: 13px;
            font-weight: 550;
            outline: 0;
        }

        .records-input:focus,
        .records-select:focus {
            background: var(--rec-surface);
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
        }

        .records-table-wrap {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: hidden;
        }

        .records-table {
            width: 100%;
            max-width: 100%;
            border-collapse: separate;
            border-spacing: 0 8px;
            table-layout: fixed;
        }

        .records-table th {
            text-align: left;
            color: var(--rec-muted);
            font-size: 10.5px;
            font-weight: 650;
            text-transform: uppercase;
            letter-spacing: .04em;
            padding: 0 9px 5px;
        }

        .records-table td {
            background: var(--rec-surface);
            border-top: 1px solid var(--rec-border);
            border-bottom: 1px solid var(--rec-border);
            color: var(--rec-text);
            padding: 11px 9px;
            font-size: 12px;
            font-weight: 550;
            vertical-align: middle;
            overflow-wrap: anywhere;
        }

        .records-table td:first-child {
            border-left: 1px solid var(--rec-border);
            border-radius: 8px 0 0 8px;
        }

        .records-table td:last-child {
            border-right: 1px solid var(--rec-border);
            border-radius: 0 8px 8px 0;
        }

        .records-table tbody tr { cursor: pointer; }
        .records-table tbody tr:hover td { background: color-mix(in srgb, var(--rec-primary) 4%, var(--rec-surface)); }
        .records-table tbody tr.active td { background: color-mix(in srgb, var(--rec-primary) 7%, var(--rec-surface)); }
        .records-table tbody tr.active td:first-child { border-left-color: var(--rec-primary); }

        .run-code,
        .employee-name {
            color: var(--rec-deep);
            font-weight: 650;
        }

        .row-muted {
            display: block;
            margin-top: 3px;
            color: var(--rec-muted);
            font-size: 11px;
            font-weight: 550;
        }

        .records-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            max-width: 100%;
            min-height: 24px;
            padding: 4px 8px;
            border-radius: 5px;
            color: var(--tone, var(--rec-muted));
            background: color-mix(in srgb, var(--tone, var(--rec-muted)) 10%, var(--rec-surface));
            border: 1px solid color-mix(in srgb, var(--tone, var(--rec-muted)) 15%, var(--rec-border));
            font-size: 10.5px;
            font-weight: 600;
            line-height: 1.1;
        }

        .records-chip.green { --tone: var(--rec-green); }
        .records-chip.blue { --tone: var(--rec-blue); }
        .records-chip.orange { --tone: var(--rec-orange); }
        .records-chip.red { --tone: var(--rec-red); }
        .records-chip.muted { --tone: var(--rec-muted); }

        .records-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .records-detail {
            min-width: 0;
            padding: 13px;
            border: 1px solid var(--rec-border-light);
            border-radius: 8px;
            background: var(--rec-soft);
        }

        .records-detail span {
            display: block;
            color: var(--rec-muted);
            font-size: 11px;
            font-weight: 550;
        }

        .records-detail strong {
            display: block;
            margin-top: 5px;
            color: var(--rec-deep);
            font-size: 13px;
            font-weight: 650;
            overflow-wrap: anywhere;
        }

        .employee-list {
            display: grid;
            gap: 8px;
            max-height: 380px;
            overflow-y: auto;
            padding-right: 2px;
        }

        .employee-pay-row,
        .payslip-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 12px;
            align-items: center;
            padding: 11px;
            border: 1px solid var(--rec-border-light);
            border-radius: 8px;
            background: var(--rec-soft);
            min-width: 0;
        }

        .payslip-row {
            cursor: pointer;
            transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
        }

        .payslip-row:hover {
            border-color: var(--rec-border-hover);
            background: var(--rec-control);
            box-shadow: var(--rec-shadow);
        }

        .payslip-row:focus-visible {
            outline: 2px solid var(--rec-primary);
            outline-offset: 2px;
        }

        .employee-pay-row strong,
        .payslip-row strong {
            display: block;
            color: var(--rec-deep);
            font-size: 12.5px;
            font-weight: 650;
            overflow-wrap: anywhere;
        }

        .employee-pay-row small,
        .payslip-row small {
            display: block;
            margin-top: 3px;
            color: var(--rec-muted);
            font-size: 11px;
            font-weight: 550;
            overflow-wrap: anywhere;
        }

        .records-action-row {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }

        .records-empty {
            padding: 28px;
            text-align: center;
            color: var(--rec-muted);
            font-size: 13px;
            font-weight: 550;
            border: 1px dashed var(--rec-border);
            border-radius: 8px;
            background: var(--rec-soft);
        }

        .records-toast {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 20000;
            display: none;
            max-width: 360px;
            padding: 13px 15px;
            border-radius: 8px;
            border: 1px solid var(--rec-border);
            background: var(--rec-surface);
            color: var(--rec-deep);
            box-shadow: var(--rec-shadow-hover);
            font-size: 13px;
            font-weight: 550;
        }

        .records-toast.show { display: block; }
        .records-toast.error { color: var(--rec-red); }

        .records-loading {
            opacity: .65;
            pointer-events: none;
        }

        .records-payslip-modal {
            position: fixed;
            inset: 0;
            z-index: 21000;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .records-payslip-modal.open {
            display: flex;
        }

        .records-payslip-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
        }

        .records-payslip-panel {
            position: relative;
            z-index: 1;
            width: min(720px, 100%);
            max-height: min(88vh, 900px);
            display: flex;
            flex-direction: column;
            border: 1px solid var(--rec-border);
            border-radius: 12px;
            background: var(--rec-surface);
            box-shadow: var(--rec-shadow-hover);
            overflow: hidden;
        }

        .records-payslip-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            padding: 16px 18px;
            border-bottom: 1px solid var(--rec-border-light);
            background: var(--rec-soft);
        }

        .records-payslip-head h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            color: var(--rec-deep);
        }

        .records-payslip-head p {
            margin: 4px 0 0;
            font-size: 12px;
            color: var(--rec-muted);
        }

        .records-payslip-close {
            border: 1px solid var(--rec-border-control);
            background: var(--rec-control);
            color: var(--rec-deep);
            border-radius: 8px;
            width: 34px;
            height: 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex: 0 0 auto;
        }

        .records-payslip-close:hover {
            background: var(--rec-control-hover);
        }

        .records-payslip-body {
            padding: 18px;
            overflow-y: auto;
            flex: 1 1 auto;
            min-height: 0;
        }

        .records-payslip-body .payslip-snapshot {
            max-width: 100%;
        }

        .records-payslip-foot {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 18px;
            align-items: center;
            justify-content: space-between;
            padding: 12px 18px;
            border-top: 1px solid var(--rec-border-light);
            background: var(--rec-soft);
            font-size: 12px;
            color: var(--rec-muted);
        }

        .records-payslip-foot strong {
            color: var(--rec-deep);
        }

        .payroll-records-page strong { font-weight: 650; }

        @media (max-width: 1240px) {
            .records-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .records-layout { grid-template-columns: 1fr; }
        }

        @media (max-width: 820px) {
            .records-header,
            .records-title {
                align-items: flex-start;
            }

            .records-header { flex-direction: column; }
            .records-actions { width: 100%; justify-content: stretch; }
            .records-actions .records-btn { flex: 1 1 100%; }
            .records-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .records-search-row { grid-template-columns: 1fr; }
            .records-detail-grid { grid-template-columns: 1fr; }

            .records-table thead { display: none; }
            .records-table,
            .records-table tbody,
            .records-table tr,
            .records-table td {
                display: block;
                width: 100%;
            }

            .records-table tr {
                margin-bottom: 10px;
                padding: 10px;
                border: 1px solid var(--rec-border);
                border-radius: 8px;
                background: var(--rec-surface);
            }

            .records-table td {
                border: 0 !important;
                border-radius: 0 !important;
                padding: 8px 4px;
            }

            .records-table td::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 3px;
                color: var(--rec-muted);
                font-size: 10px;
                font-weight: 650;
                text-transform: uppercase;
                letter-spacing: .04em;
            }
        }

        @media (max-width: 520px) {
            .records-title { gap: 12px; }
            .records-icon { width: 50px; height: 50px; border-radius: 8px; }
            .records-stats { grid-template-columns: 1fr; }
            .employee-pay-row,
            .payslip-row { grid-template-columns: 1fr; }
            .records-action-row { justify-content: stretch; }
            .records-action-row .records-btn { flex: 1 1 100%; }
            .records-toast { left: 18px; right: 18px; bottom: 18px; }
        }


        /* =========================================================
           UI refinement patch — ERP preference alignment
           Scope: Payroll Records only
           ========================================================= */
        .payroll-records-page {
            --rec-radius-xs: 5px;
            --rec-radius-sm: 6px;
            --rec-radius-md: 8px;
            font-family: "Outfit", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            overflow-x: hidden;
        }

        .payroll-records-page :where(h2, h3, strong, .records-stat strong, .run-code) {
            font-weight: 600 !important;
        }

        .payroll-records-page :where(.payroll-nav, .records-header, .records-stat, .records-card, .records-detail, .payslip-row, .employee-pay-row, .records-empty, .records-loading) {
            border-radius: var(--rec-radius-md) !important;
        }

        .payroll-records-page :where(.records-icon, .records-stat-icon) {
            border-radius: var(--rec-radius-md) !important;
        }

        .payroll-records-page :where(.records-btn, .records-input, .records-select, .records-toast) {
            border-radius: var(--rec-radius-sm) !important;
        }

        .payroll-records-page :where(.records-chip) {
            border-radius: var(--rec-radius-xs) !important;
        }

        .records-header {
            padding: 14px;
            background: var(--rec-surface);
            border: 1px solid var(--rec-border);
            box-shadow: var(--rec-shadow);
        }

        .records-stats,
        .records-layout {
            align-items: stretch;
            min-width: 0;
        }

        .records-card {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .records-card-body {
            min-height: 0;
        }

        .records-main,
        .records-side {
            min-width: 0;
            min-height: 0;
        }

        .records-side {
            display: grid;
            grid-template-rows: minmax(0, 1fr) minmax(0, 1fr);
            gap: 16px;
        }

        .records-table-wrap {
            max-height: 430px;
            overflow: auto;
        }

        .employee-list,
        [data-payslip-list] {
            max-height: 360px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .records-detail-grid {
            max-height: 280px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .records-table {
            min-width: 0;
        }

        @media (max-width: 1240px) {
            .records-side {
                grid-template-rows: auto;
            }
        }

        @media (max-width: 820px) {
            .records-header {
                display: grid;
                gap: 12px;
            }
            .records-actions {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr;
            }
            .records-btn {
                width: 100%;
                justify-content: center;
            }
            .records-table-wrap {
                max-height: 460px;
                overflow: visible;
            }
            .employee-list,
            [data-payslip-list] {
                max-height: 330px;
            }
            .records-table tr {
                border-radius: var(--rec-radius-md) !important;
            }
        }

        @media (max-width: 520px) {
            .records-title {
                align-items: flex-start;
            }
            .records-icon {
                width: 44px !important;
                height: 44px !important;
                border-radius: var(--rec-radius-md) !important;
            }
            .records-title h2 {
                font-size: 21px;
            }
            .payroll-nav a {
                min-height: 34px;
                padding: 0 10px;
                font-size: 12px;
                border-radius: var(--rec-radius-sm) !important;
            }
        }


        /* =========================================================
           Horizontal scroll / responsive refinement patch
           Scope: Payroll Records only
           ========================================================= */
        .payroll-records-page,
        .payroll-records-page .records-shell,
        .payroll-records-page .records-layout,
        .payroll-records-page .records-main,
        .payroll-records-page .records-side,
        .payroll-records-page .records-card,
        .payroll-records-page .records-card-body {
            max-width: 100%;
            min-width: 0;
            overflow-x: hidden;
        }

        .payroll-records-page .records-shell {
            gap: 14px;
        }

        .payroll-records-page .records-stats {
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 10px;
        }

        .payroll-records-page .records-stat {
            min-height: 88px;
            padding: 12px;
            gap: 7px;
        }

        .payroll-records-page .records-stat-icon.tone-primary { --tone: var(--rec-primary); }
        .payroll-records-page .records-stat-icon.tone-green { --tone: var(--rec-green); }
        .payroll-records-page .records-stat-icon.tone-blue { --tone: var(--rec-blue); }
        .payroll-records-page .records-stat-icon.tone-purple { --tone: var(--rec-purple); }
        .payroll-records-page .records-stat-icon.tone-red { --tone: var(--rec-red); }

        .payroll-records-page .records-layout {
            grid-template-columns: minmax(0, 1fr) minmax(280px, 360px);
            gap: 14px;
            align-items: stretch;
        }

        .payroll-records-page .records-card-head,
        .payroll-records-page .records-card-body {
            padding-left: 14px;
            padding-right: 14px;
        }

        .payroll-records-page .records-table-wrap {
            max-height: 360px;
            overflow-y: auto;
            overflow-x: hidden;
            border-radius: var(--rec-radius-md);
        }

        .payroll-records-page .records-table {
            width: 100%;
            min-width: 0 !important;
            max-width: 100%;
            table-layout: fixed;
            border-spacing: 0 6px;
        }

        .payroll-records-page .records-table .rec-col-month { width: 17%; }
        .payroll-records-page .records-table .rec-col-code { width: 22%; }
        .payroll-records-page .records-table .rec-col-emp { width: 9%; }
        .payroll-records-page .records-table .rec-col-money { width: 14%; }
        .payroll-records-page .records-table .rec-col-status { width: 12%; }

        .payroll-records-page .records-table th,
        .payroll-records-page .records-table td {
            padding-left: 6px;
            padding-right: 6px;
            font-size: 11.5px;
            line-height: 1.35;
            white-space: normal;
            overflow-wrap: anywhere;
            word-break: normal;
        }

        .payroll-records-page .records-table td:first-child {
            border-radius: var(--rec-radius-md) 0 0 var(--rec-radius-md) !important;
        }

        .payroll-records-page .records-table td:last-child {
            border-radius: 0 var(--rec-radius-md) var(--rec-radius-md) 0 !important;
        }

        .payroll-records-page .run-code,
        .payroll-records-page .employee-name,
        .payroll-records-page .employee-pay-row strong,
        .payroll-records-page .payslip-row strong {
            overflow-wrap: anywhere;
        }

        .payroll-records-page .records-pay-amount {
            text-align: right;
            min-width: 94px;
        }

        .payroll-records-page .employee-pay-row,
        .payroll-records-page .payslip-row {
            grid-template-columns: minmax(0, 1fr) auto;
        }

        .payroll-records-page .records-side {
            grid-template-rows: auto auto auto;
        }

        .payroll-records-page .records-detail-grid,
        .payroll-records-page .employee-list,
        .payroll-records-page [data-payslip-list] {
            scrollbar-width: thin;
        }

        @media (max-width: 1540px) {
            .payroll-records-page .records-layout {
                grid-template-columns: 1fr;
            }

            .payroll-records-page .records-side {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 1180px) {
            .payroll-records-page .records-side {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .payroll-records-page .records-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 820px) {
            .payroll-records-page .payroll-nav {
                border-radius: var(--rec-radius-md) !important;
            }

            .payroll-records-page .records-table-wrap {
                max-height: none;
                overflow: visible;
            }

            .payroll-records-page .records-table {
                min-width: 0 !important;
            }

            .payroll-records-page .records-table tr {
                border-radius: var(--rec-radius-md) !important;
            }

            .payroll-records-page .records-table td {
                white-space: normal;
            }

            .payroll-records-page .records-pay-amount {
                text-align: left;
                min-width: 0;
            }
        }

        @media (max-width: 560px) {
            .payroll-records-page .records-stats {
                grid-template-columns: 1fr;
            }

            .payroll-records-page .records-header,
            .payroll-records-page .records-card-head,
            .payroll-records-page .records-card-body {
                padding-left: 12px;
                padding-right: 12px;
            }

            .payroll-records-page .records-title {
                display: grid;
                grid-template-columns: auto minmax(0, 1fr);
            }
        }

    </style>

    <div class="records-shell">
        <nav class="payroll-nav" aria-label="Payroll navigation">
            <?php foreach ($payrollNav as $nav): ?>
                <a href="#<?= esc($nav['slug']); ?>"
                   class="<?= $nav['slug'] === $activePayrollSlug ? 'active' : ''; ?>"
                   data-route="<?= esc($nav['slug']); ?>">
                    <i data-lucide="<?= esc($nav['icon']); ?>"></i>
                    <span><?= esc($nav['label']); ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <header class="records-header">
            <div class="records-title">
                <span class="records-icon"><i data-lucide="history"></i></span>
                <div>
                    <h2>Payroll Records</h2>
                    <p>After-payment history: run results, Finance references, and payslips.</p>
                </div>
            </div>
            <div class="records-actions">
                <a href="#process-payroll" data-route="process-payroll" class="records-btn primary"><i data-lucide="calculator"></i> Process Payroll</a>
                <button type="button" class="records-btn soft" data-refresh-records><i data-lucide="refresh-cw"></i> Refresh</button>
            </div>
        </header>

        <section class="records-stats">
            <article class="records-stat">
                <div class="records-stat-top"><span>Total Runs</span><span class="records-stat-icon tone-primary"><i data-lucide="clipboard-list"></i></span></div>
                <strong><?= (int) ($stats['runs'] ?? 0); ?></strong>
                <small>All payroll cycles</small>
            </article>
            <article class="records-stat">
                <div class="records-stat-top"><span>Paid Runs</span><span class="records-stat-icon tone-green"><i data-lucide="check-circle-2"></i></span></div>
                <strong><?= (int) ($stats['paid_runs'] ?? 0); ?></strong>
                <small>Completed locally</small>
            </article>
            <article class="records-stat">
                <div class="records-stat-top"><span>Payslips</span><span class="records-stat-icon tone-blue"><i data-lucide="file-badge-2"></i></span></div>
                <strong><?= (int) ($stats['payslips'] ?? 0); ?></strong>
                <small>Generated records</small>
            </article>
            <article class="records-stat">
                <div class="records-stat-top"><span>Net Processed</span><span class="records-stat-icon tone-purple"><i data-lucide="indian-rupee"></i></span></div>
                <strong><?= hrms_record_money($stats['net_total'] ?? 0); ?></strong>
                <small>Total net payable</small>
            </article>
            <article class="records-stat">
                <div class="records-stat-top"><span>Failed Runs</span><span class="records-stat-icon tone-red"><i data-lucide="alert-triangle"></i></span></div>
                <strong><?= (int) ($stats['failed_runs'] ?? 0); ?></strong>
                <small>Needs correction</small>
            </article>
        </section>

        <section class="records-layout">
            <div class="records-main">
                <article class="records-card">
                    <div class="records-card-head">
                        <div>
                            <h3 class="records-card-title"><i data-lucide="database"></i> Payroll Run History</h3>
                            <p class="records-card-note">Select a run to view employee payroll and payslips.</p>
                        </div>
                    </div>
                    <div class="records-card-body">
                        <div class="records-search-row">
                            <input type="search" class="records-input" data-run-search placeholder="Search month, run code, status...">
                            <select class="records-select" data-run-filter>
                                <option value="">All status</option>
                                <option value="paid">Paid</option>
                                <option value="partially_paid">Partially paid</option>
                                <option value="locked">Locked</option>
                                <option value="calculated">Calculated</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>

                        <?php if (!empty($runs)): ?>
                            <div class="records-table-wrap">
                                <table class="records-table" data-runs-table>
                                    <thead>
                                        <tr>
                                            <th class="rec-col-month">Month</th>
                                            <th class="rec-col-code">Run Code</th>
                                            <th class="rec-col-emp">Employees</th>
                                            <th class="rec-col-money">Gross</th>
                                            <th class="rec-col-money">Net</th>
                                            <th class="rec-col-status">Status</th>
                                            <th class="rec-col-status">Payment</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($runs as $run):
                                            $runId = (int) ($run['id'] ?? 0);
                                            $runCode = $run['run_code'] ?? $run['payroll_code'] ?? ('RUN-' . $runId);
                                            $searchText = strtolower(hrms_record_month($run['payroll_month'] ?? '') . ' ' . $runCode . ' ' . ($run['status'] ?? '') . ' ' . ($run['payment_status'] ?? ''));
                                            $statusTone = hrms_record_tone($run['status'] ?? '');
                                            $paymentTone = hrms_record_tone($run['payment_status'] ?? '');
                                        ?>
                                            <tr data-run-id="<?= $runId; ?>"
                                                data-status="<?= esc($run['payment_status'] ?? $run['status'] ?? ''); ?>"
                                                data-search="<?= esc($searchText); ?>"
                                                class="<?= $runId === $selectedRunId ? 'active' : ''; ?>">
                                                <td data-label="Month"><span class="run-code"><?= esc(hrms_record_month($run['payroll_month'] ?? '')); ?></span><span class="row-muted">Salary date <?= esc(hrms_record_date($run['salary_date'] ?? '')); ?></span></td>
                                                <td data-label="Run Code"><span class="run-code"><?= esc($runCode); ?></span><span class="row-muted">Created <?= esc(hrms_record_date($run['created_at'] ?? '')); ?></span></td>
                                                <td data-label="Employees"><strong><?= (int) ($run['total_employees'] ?? 0); ?></strong></td>
                                                <td data-label="Gross"><strong><?= hrms_record_money($run['gross_earnings_total'] ?? $run['gross_total'] ?? 0); ?></strong><span class="row-muted">Ded. <?= hrms_record_money($run['deduction_total'] ?? $run['deductions_total'] ?? 0); ?></span></td>
                                                <td data-label="Net"><strong><?= hrms_record_money($run['net_payable_total'] ?? 0); ?></strong></td>
                                                <td data-label="Status"><span class="records-chip <?= esc($statusTone); ?>"><?= esc(hrms_record_label($run['status'] ?? '')); ?></span></td>
                                                <td data-label="Payment"><span class="records-chip <?= esc($paymentTone); ?>"><?= esc(hrms_record_label($run['payment_status'] ?? 'pending')); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="records-empty">No payroll runs found. Generate payroll from Process Payroll.</div>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="records-card">
                    <div class="records-card-head">
                        <div>
                            <h3 class="records-card-title"><i data-lucide="users"></i> Employee Payroll Result</h3>
                            <p class="records-card-note" data-items-note><?= !empty($items) ? count($items) . ' employees in selected run.' : 'No employee result available.'; ?></p>
                        </div>
                    </div>
                    <div class="records-card-body">
                        <div class="employee-list" data-items-list>
                            <?php if (!empty($items)): ?>
                                <?php foreach ($items as $item):
                                    $itemName = $item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? 'Employee';
                                    $itemCode = $item['employee_code'] ?? $item['employee_code_snapshot'] ?? '';
                                    $paymentTone = hrms_record_tone($item['payment_status'] ?? 'pending');
                                ?>
                                    <div class="employee-pay-row">
                                        <div>
                                            <strong><?= esc($itemName); ?></strong>
                                            <small><?= esc($itemCode); ?> · Gross <?= hrms_record_money($item['earned_gross'] ?? $item['gross_earnings'] ?? 0); ?> · Deductions <?= hrms_record_money($item['employee_deductions_total'] ?? $item['employee_deduction_total'] ?? 0); ?></small>
                                        </div>
                                        <div class="records-pay-amount">
                                            <strong><?= hrms_record_money($item['net_payable'] ?? 0); ?></strong>
                                            <small><span class="records-chip <?= esc($paymentTone); ?>"><?= esc(hrms_record_label($item['payment_status'] ?? 'pending')); ?></span></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="records-empty">No employee rows found for this payroll run.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </div>

            <aside class="records-side">
                <article class="records-card">
                    <div class="records-card-head">
                        <div>
                            <h3 class="records-card-title"><i data-lucide="file-check-2"></i> Selected Run</h3>
                            <p class="records-card-note" data-selected-run-label><?= $selectedRun ? esc($selectedRunCode) : 'No run selected'; ?></p>
                        </div>
                    </div>
                    <div class="records-card-body">
                        <?php if ($selectedRun): ?>
                            <div class="records-detail-grid" data-run-details>
                                <div class="records-detail"><span>Month</span><strong><?= esc(hrms_record_month($selectedRun['payroll_month'] ?? '')); ?></strong></div>
                                <div class="records-detail"><span>Run Status</span><strong><?= esc(hrms_record_label($selectedRun['status'] ?? '')); ?></strong></div>
                                <div class="records-detail"><span>Payment</span><strong><?= esc(hrms_record_label($selectedRun['payment_status'] ?? 'pending')); ?></strong></div>
                                <div class="records-detail"><span>Employees</span><strong><?= (int) ($selectedRun['total_employees'] ?? 0); ?></strong></div>
                                <div class="records-detail"><span>Gross</span><strong><?= hrms_record_money($selectedRun['gross_earnings_total'] ?? $selectedRun['gross_total'] ?? 0); ?></strong></div>
                                <div class="records-detail"><span>Deductions</span><strong><?= hrms_record_money($selectedRun['deduction_total'] ?? $selectedRun['deductions_total'] ?? 0); ?></strong></div>
                                <div class="records-detail"><span>Employer Cost</span><strong><?= hrms_record_money($selectedRun['employer_contribution_total'] ?? $selectedRun['employer_contributions_total'] ?? 0); ?></strong></div>
                                <div class="records-detail"><span>Net Payable</span><strong><?= hrms_record_money($selectedRun['net_payable_total'] ?? 0); ?></strong></div>
                                <?php if ($showFinanceRef): ?>
                                <div class="records-detail"><span>Finance Request No</span><strong><?= esc($financeRequestNo); ?></strong></div>
                                <?php endif; ?>
                                <?php if ($financeEnabled): ?>
                                <div class="records-detail"><span>Finance Status</span><strong><?= esc((string) ($ui['ui_finance_status_label'] ?? hrms_record_label($selectedRun['erp_status'] ?? 'not_sent'))); ?></strong></div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="records-empty" data-run-details>No payroll run selected.</div>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="records-card">
                    <div class="records-card-head">
                        <div>
                            <h3 class="records-card-title"><i data-lucide="file-badge-2"></i> Payslips</h3>
                            <p class="records-card-note" data-payslip-note><?php
                                if ($canGeneratePayslips) {
                                    echo !empty($payslips) ? count($payslips) . ' payslips found.' : 'Generate payslips for this finalized run.';
                                } else {
                                    echo 'Payslips can be generated after Finance confirms payment.';
                                }
                            ?></p>
                        </div>
                        <div class="records-action-row">
                            <button type="button" class="records-btn soft" data-generate-payslips <?= ($selectedRunId && $canGeneratePayslips) ? '' : 'disabled'; ?> title="<?= $canGeneratePayslips ? '' : 'Available after the payroll is finalized'; ?>"><i data-lucide="file-plus-2"></i> Generate</button>
                            <button type="button" class="records-btn primary" data-release-payslips <?= ($selectedRunId && $canReleasePayslips) ? '' : 'disabled'; ?> title="<?= $canReleasePayslips ? '' : 'Generate payslips first'; ?>"><i data-lucide="send"></i> Release</button>
                        </div>
                    </div>
                    <div class="records-card-body">
                        <div class="employee-list" data-payslip-list>
                            <?php if (!empty($payslips)): ?>
                                <?php foreach ($payslips as $payslip):
                                    $payslipName = $payslip['display_name_snapshot'] ?? $payslip['employee_name_snapshot'] ?? 'Employee';
                                    $statusTone = hrms_record_tone($payslip['status'] ?? 'generated');
                                    $payslipId = (int) ($payslip['id'] ?? 0);
                                    $netPayable = (float) ($payslip['net_payable'] ?? 0);
                                ?>
                                    <div class="payslip-row" data-payslip-id="<?= $payslipId; ?>" role="button" tabindex="0" title="View payslip details">
                                        <div>
                                            <strong><?= esc($payslipName); ?></strong>
                                            <small><?= esc($payslip['payslip_number'] ?? ''); ?> · <?= esc(hrms_record_month($payslip['payslip_month'] ?? '')); ?> · Net <?= esc('₹' . number_format($netPayable, 2)); ?></small>
                                        </div>
                                        <span class="records-chip <?= esc($statusTone); ?>"><?= esc(hrms_record_label($payslip['status'] ?? 'generated')); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="records-empty">No payslips generated for this run.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>

                <article class="records-card">
                    <div class="records-card-head">
                        <div>
                            <h3 class="records-card-title"><i data-lucide="activity"></i> Payment Summary</h3>
                            <p class="records-card-note"><?= $financeEnabled ? 'Payment status follows Finance confirmation.' : 'Demo payment mode — payment handled inside HRMS.'; ?></p>
                        </div>
                    </div>
                    <div class="records-card-body">
                        <div class="records-detail-grid">
                            <div class="records-detail"><span>Paid payslips</span><strong data-paid-payslips><?= (int) $paidPayslips; ?></strong></div>
                            <div class="records-detail"><span>Released payslips</span><strong data-released-payslips><?= (int) $releasedPayslips; ?></strong></div>
                            <div class="records-detail"><span>Payment source</span><strong><?= $financeEnabled ? 'Finance' : 'Demo (HRMS)'; ?></strong></div>
                            <div class="records-detail"><span>Current flow</span><strong><?= $financeEnabled ? 'Process → Review → Finance → Payslip' : 'Process → Demo Pay → Payslip'; ?></strong></div>
                        </div>
                    </div>
                </article>
            </aside>
        </section>
    </div>

    <div class="records-payslip-modal" data-payslip-modal aria-hidden="true">
        <div class="records-payslip-backdrop" data-payslip-close></div>
        <div class="records-payslip-panel" role="dialog" aria-modal="true" aria-labelledby="records-payslip-title">
            <div class="records-payslip-head">
                <div>
                    <h3 id="records-payslip-title" data-payslip-modal-title>Payslip</h3>
                    <p data-payslip-modal-subtitle></p>
                </div>
                <button type="button" class="records-payslip-close" data-payslip-close aria-label="Close payslip"><i data-lucide="x"></i></button>
            </div>
            <div class="records-payslip-body" data-payslip-modal-body>
                <div class="records-empty">Loading payslip…</div>
            </div>
            <div class="records-payslip-foot">
                <span data-payslip-modal-meta></span>
                <strong data-payslip-modal-net></strong>
            </div>
        </div>
    </div>

    <div class="records-toast" data-records-toast></div>

    <script>
    (function () {
        var page = document.querySelector('[data-records-page]');
        if (!page || page.dataset.ready === '1') return;
        page.dataset.ready = '1';

        var endpoints = {};
        try { endpoints = JSON.parse(page.getAttribute('data-endpoints') || '{}'); } catch (e) { endpoints = {}; }

        function money(value) {
            var number = Number(value || 0);
            return '₹' + number.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }

        function label(value) {
            value = String(value || 'Not set').replace(/_/g, ' ');
            return value.replace(/\b\w/g, function (match) { return match.toUpperCase(); });
        }

        function monthLabel(value) {
            if (!value) return 'Not set';
            var d = new Date(value);
            return isNaN(d.getTime()) ? 'Not set' : d.toLocaleDateString('en-IN', {month: 'short', year: 'numeric'});
        }

        function dateLabel(value) {
            if (!value) return 'Not set';
            var d = new Date(value);
            return isNaN(d.getTime()) ? 'Not set' : d.toLocaleDateString('en-IN', {month: 'short', day: '2-digit', year: 'numeric'});
        }

        function tone(value) {
            value = String(value || '').toLowerCase();
            if (['paid', 'released', 'completed', 'success', 'accepted'].indexOf(value) >= 0) return 'green';
            if (['partially_paid', 'partial', 'generated', 'locked', 'calculated'].indexOf(value) >= 0) return 'blue';
            if (['pending', 'draft', 'not_sent', 'not_required'].indexOf(value) >= 0) return 'orange';
            if (['failed', 'rejected', 'cancelled'].indexOf(value) >= 0) return 'red';
            return 'muted';
        }

        function showToast(message, isError) {
            var toast = page.querySelector('[data-records-toast]');
            if (!toast) return;
            toast.textContent = message;
            toast.className = 'records-toast show' + (isError ? ' error' : '');
            window.clearTimeout(toast._timer);
            toast._timer = window.setTimeout(function () { toast.className = 'records-toast'; }, 3000);
        }

        function postAction(url, runId) {
            var fd = new FormData();
            fd.append('run_id', runId);
            return fetch(url, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            }).then(function (response) { return response.json(); });
        }

        function runId() {
            return Number(page.getAttribute('data-selected-run-id') || 0);
        }

        function updatePayslipActions(run, payslips) {
            var payment = String((run && run.payment_status) || 'pending').toLowerCase();
            var status = String((run && run.status) || '').toLowerCase();
            var financeEnabled = page.getAttribute('data-finance-enabled') === '1';
            var isPaid = payment === 'paid' || payment === 'partially_paid';
            var finalized = isPaid || status === 'locked' || status === 'completed' || status === 'paid';
            var hasPayslips = payslips && payslips.length > 0;
            var generateBtn = page.querySelector('[data-generate-payslips]');
            var releaseBtn = page.querySelector('[data-release-payslips]');
            var note = page.querySelector('[data-payslip-note]');
            if (generateBtn) {
                generateBtn.disabled = !finalized;
                generateBtn.title = finalized ? '' : (financeEnabled ? 'Available after the payroll is finalized' : 'Available after the payroll is finalized');
            }
            var unreleased = (payslips || []).some(function (slip) {
                return String((slip && slip.status) || '').toLowerCase() === 'generated';
            });
            if (releaseBtn) {
                releaseBtn.disabled = !(finalized && unreleased);
                releaseBtn.title = (finalized && unreleased) ? '' : 'Release after payslips are generated';
            }
            if (note) {
                note.textContent = finalized
                    ? (hasPayslips ? payslips.length + ' payslips found.' : 'Generate payslips for this finalized run.')
                    : 'Payslips can be generated after the payroll is finalized.';
            }
        }

        function renderRunDetails(run) {
            var box = page.querySelector('[data-run-details]');
            var labelEl = page.querySelector('[data-selected-run-label]');
            if (!box || !run) return;
            var code = run.run_code || run.payroll_code || ('RUN-' + (run.id || ''));
            if (labelEl) labelEl.textContent = code;
            box.className = 'records-detail-grid';
            var rows = [
                ['Month', monthLabel(run.payroll_month)],
                ['Run Status', label(run.status)],
                ['Payment', label(run.payment_status || 'pending')],
                ['Employees', String(run.total_employees || 0)],
                ['Gross', money(run.gross_earnings_total || run.gross_total)],
                ['Deductions', money(run.deduction_total || run.deductions_total)],
                ['Employer Cost', money(run.employer_contribution_total || run.employer_contributions_total)],
                ['Net Payable', money(run.net_payable_total)]
            ];
            if (run.finance_request_no) {
                rows.push(['Finance Request No', run.finance_request_no]);
            }
            box.innerHTML = rows.map(function (row) {
                return '<div class="records-detail"><span>' + row[0] + '</span><strong>' + row[1] + '</strong></div>';
            }).join('');
        }

        function renderItems(items) {
            var list = page.querySelector('[data-items-list]');
            var note = page.querySelector('[data-items-note]');
            if (!list) return;
            if (note) note.textContent = (items && items.length ? items.length + ' employees in selected run.' : 'No employee result available.');
            if (!items || !items.length) {
                list.innerHTML = '<div class="records-empty">No employee rows found for this payroll run.</div>';
                return;
            }
            list.innerHTML = items.map(function (item) {
                var name = item.display_name_snapshot || item.employee_name_snapshot || 'Employee';
                var code = item.employee_code || item.employee_code_snapshot || '';
                var payment = item.payment_status || 'pending';
                return '<div class="employee-pay-row">'
                    + '<div><strong>' + escapeHtml(name) + '</strong><small>' + escapeHtml(code) + ' · Gross ' + money(item.earned_gross || item.gross_earnings) + ' · Deductions ' + money(item.employee_deductions_total || item.employee_deduction_total) + '</small></div>'
                    + '<div class="records-pay-amount"><strong>' + money(item.net_payable) + '</strong><small><span class="records-chip ' + tone(payment) + '">' + label(payment) + '</span></small></div>'
                    + '</div>';
            }).join('');
        }

        function renderPayslips(payslips) {
            var list = page.querySelector('[data-payslip-list]');
            var note = page.querySelector('[data-payslip-note]');
            var paid = 0;
            var released = 0;
            if (!list) return;
            if (note) note.textContent = (payslips && payslips.length ? payslips.length + ' payslips found.' : 'Generate payslips after payment.');
            if (!payslips || !payslips.length) {
                list.innerHTML = '<div class="records-empty">No payslips generated for this run.</div>';
                updateCounts(0, 0);
                return;
            }
            list.innerHTML = payslips.map(function (payslip) {
                var name = payslip.display_name_snapshot || payslip.employee_name_snapshot || 'Employee';
                var status = payslip.status || 'generated';
                var payslipId = Number(payslip.id || 0);
                var net = money(payslip.net_payable || 0);
                if (status === 'released') released++;
                if (['paid', 'partially_paid'].indexOf(String(payslip.payment_status || '')) >= 0) paid++;
                return '<div class="payslip-row" data-payslip-id="' + payslipId + '" role="button" tabindex="0" title="View payslip details">'
                    + '<div><strong>' + escapeHtml(name) + '</strong><small>' + escapeHtml(payslip.payslip_number || '') + ' · ' + monthLabel(payslip.payslip_month) + ' · Net ' + net + '</small></div>'
                    + '<span class="records-chip ' + tone(status) + '">' + label(status) + '</span>'
                    + '</div>';
            }).join('');
            updateCounts(paid, released);
        }

        function updateCounts(paid, released) {
            var paidEl = page.querySelector('[data-paid-payslips]');
            var releasedEl = page.querySelector('[data-released-payslips]');
            if (paidEl) paidEl.textContent = String(paid || 0);
            if (releasedEl) releasedEl.textContent = String(released || 0);
        }

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function (match) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[match];
            });
        }

        var payslipModal = page.querySelector('[data-payslip-modal]');
        var payslipModalTitle = page.querySelector('[data-payslip-modal-title]');
        var payslipModalSubtitle = page.querySelector('[data-payslip-modal-subtitle]');
        var payslipModalBody = page.querySelector('[data-payslip-modal-body]');
        var payslipModalMeta = page.querySelector('[data-payslip-modal-meta]');
        var payslipModalNet = page.querySelector('[data-payslip-modal-net]');

        function closePayslipModal() {
            if (!payslipModal) return;
            payslipModal.classList.remove('open');
            payslipModal.setAttribute('aria-hidden', 'true');
        }

        function openPayslipDetail(payslipId) {
            payslipId = Number(payslipId || 0);
            if (!payslipId || !endpoints.payslipDetails || !payslipModal) return;

            payslipModal.classList.add('open');
            payslipModal.setAttribute('aria-hidden', 'false');
            if (payslipModalTitle) payslipModalTitle.textContent = 'Payslip';
            if (payslipModalSubtitle) payslipModalSubtitle.textContent = 'Loading…';
            if (payslipModalBody) payslipModalBody.innerHTML = '<div class="records-empty">Loading payslip…</div>';
            if (payslipModalMeta) payslipModalMeta.textContent = '';
            if (payslipModalNet) payslipModalNet.textContent = '';

            fetch(endpoints.payslipDetails + payslipId, {
                credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            })
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (!json || json.success === false) throw new Error((json && json.message) || 'Unable to load payslip.');
                    var data = json.data || {};
                    var payslip = data.payslip || {};
                    var item = data.item || {};
                    var run = data.run || {};
                    var name = item.display_name_snapshot || payslip.display_name_snapshot || 'Employee';
                    var payslipNo = payslip.payslip_number || '';
                    var status = payslip.status || 'generated';
                    var generatedAt = payslip.generated_at || '';

                    if (payslipModalTitle) payslipModalTitle.textContent = name;
                    if (payslipModalSubtitle) {
                        payslipModalSubtitle.textContent = payslipNo + (status ? ' · ' + label(status) : '');
                    }
                    if (payslipModalBody) {
                        payslipModalBody.innerHTML = data.html_snapshot || '<div class="records-empty">No payslip content available.</div>';
                    }
                    if (payslipModalMeta) {
                        payslipModalMeta.textContent = monthLabel(payslip.payslip_month || run.payroll_month)
                            + (generatedAt ? ' · Generated ' + dateLabel(generatedAt) : '');
                    }
                    if (payslipModalNet) {
                        payslipModalNet.textContent = 'Net Payable: ' + money(item.net_payable || payslip.net_payable || 0);
                    }
                    if (window.lucide) window.lucide.createIcons();
                })
                .catch(function (err) {
                    if (payslipModalBody) {
                        payslipModalBody.innerHTML = '<div class="records-empty">' + escapeHtml(err.message || 'Unable to load payslip.') + '</div>';
                    }
                    showToast(err.message || 'Unable to load payslip.', true);
                });
        }

        page.addEventListener('click', function (event) {
            var closeTarget = event.target.closest('[data-payslip-close]');
            if (closeTarget) {
                closePayslipModal();
                return;
            }
            var row = event.target.closest('[data-payslip-id]');
            if (row && page.contains(row)) {
                openPayslipDetail(row.getAttribute('data-payslip-id'));
            }
        });

        page.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closePayslipModal();
                return;
            }
            var row = event.target.closest('[data-payslip-id]');
            if (row && (event.key === 'Enter' || event.key === ' ')) {
                event.preventDefault();
                openPayslipDetail(row.getAttribute('data-payslip-id'));
            }
        });

        function loadRun(selectedRunId) {
            selectedRunId = Number(selectedRunId || 0);
            if (!selectedRunId || !endpoints.details) return Promise.resolve();
            page.classList.add('records-loading');
            return fetch(endpoints.details + selectedRunId, {credentials: 'same-origin', headers: {'X-Requested-With': 'XMLHttpRequest'}})
                .then(function (response) { return response.json(); })
                .then(function (json) {
                    if (!json || json.success === false) throw new Error((json && json.message) || 'Unable to load payroll run.');
                    var data = json.data || {};
                    page.setAttribute('data-selected-run-id', selectedRunId);
                    page.querySelectorAll('[data-run-id]').forEach(function (row) {
                        row.classList.toggle('active', Number(row.dataset.runId || 0) === selectedRunId);
                    });
                    renderRunDetails(data.run || {});
                    renderItems(data.items || []);
                    renderPayslips(data.payslips || []);
                    updatePayslipActions(data.run || {}, data.payslips || []);
                    if (window.lucide) window.lucide.createIcons();
                })
                .catch(function (err) { showToast(err.message || 'Unable to load payroll run.', true); })
                .finally(function () { page.classList.remove('records-loading'); });
        }

        page.querySelectorAll('[data-run-id]').forEach(function (row) {
            row.addEventListener('click', function () { loadRun(row.dataset.runId); });
        });

        var search = page.querySelector('[data-run-search]');
        var filter = page.querySelector('[data-run-filter]');
        function applyFilters() {
            var q = (search ? search.value : '').toLowerCase().trim();
            var status = (filter ? filter.value : '').toLowerCase().trim();
            page.querySelectorAll('[data-runs-table] tbody tr').forEach(function (row) {
                var ok = true;
                if (q && String(row.dataset.search || '').indexOf(q) === -1) ok = false;
                if (status && String(row.dataset.status || '').toLowerCase() !== status) ok = false;
                row.style.display = ok ? '' : 'none';
            });
        }
        if (search) search.addEventListener('input', applyFilters);
        if (filter) filter.addEventListener('change', applyFilters);

        var generateBtn = page.querySelector('[data-generate-payslips]');
        if (generateBtn) {
            generateBtn.addEventListener('click', function () {
                var id = runId();
                if (!id || !endpoints.generatePayslips || generateBtn.disabled) return showToast('Select a payroll run first.', true);
                var wasEnabled = !generateBtn.disabled;
                generateBtn.disabled = true;
                postAction(endpoints.generatePayslips, id).then(function (json) {
                    if (!json || json.success === false) throw new Error((json && json.message) || 'Unable to generate payslips.');
                    showToast(json.message || 'Payslips generated.');
                    return loadRun(id);
                }).catch(function (err) {
                    showToast(err.message || 'Unable to generate payslips.', true);
                }).finally(function () {
                    if (wasEnabled) {
                        generateBtn.disabled = false;
                    }
                });
            });
        }

        var releaseBtn = page.querySelector('[data-release-payslips]');
        if (releaseBtn) {
            releaseBtn.addEventListener('click', function () {
                var id = runId();
                if (!id || !endpoints.releasePayslips) return showToast('Select a payroll run first.', true);
                postAction(endpoints.releasePayslips, id).then(function (json) {
                    if (!json || json.success === false) throw new Error((json && json.message) || 'Unable to release payslips.');
                    showToast(json.message || 'Payslips released.');
                    loadRun(id);
                }).catch(function (err) { showToast(err.message || 'Unable to release payslips.', true); });
            });
        }

        var refreshBtn = page.querySelector('[data-refresh-records]');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                var id = runId();
                if (id) {
                    loadRun(id);
                } else {
                    window.location.reload();
                }
            });
        }

        page.querySelectorAll('[data-route]').forEach(function (link) {
            link.addEventListener('click', function () {
                var slug = link.getAttribute('data-route');
                if (!slug || slug === 'payroll-records') return;
                if (window.HRMSAdmin && typeof window.HRMSAdmin.loadPage === 'function') {
                    window.HRMSAdmin.loadPage(slug);
                }
            });
        });

        if (window.lucide) window.lucide.createIcons();
    })();
    </script>
</section>
