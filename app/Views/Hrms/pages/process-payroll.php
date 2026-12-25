<?php
/**
 * HRMS Process Payroll partial
 * File: app/Views/Hrms/pages/process-payroll.php
 * PHP 7.4.33 compatible.
 */

if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('pp_money')) {
    function pp_money($value) {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('pp_label')) {
    function pp_label($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return 'Not Started';
        }
        return ucwords(str_replace('_', ' ', $value));
    }
}

if (!function_exists('pp_site_url')) {
    function pp_site_url($path) {
        if (function_exists('site_url')) {
            return site_url($path);
        }
        return '/index.php/' . ltrim((string) $path, '/');
    }
}

if (!function_exists('pp_json')) {
    function pp_json($value) {
        if (is_array($value)) {
            return $value;
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : [];
    }
}

$run = isset($run) && is_array($run) ? $run : [];
$items = isset($items) && is_array($items) ? $items : [];
$steps = isset($steps) && is_array($steps) ? $steps : [];
$overview = isset($overview) && is_array($overview) ? $overview : [];
$readiness = isset($overview['readiness']) && is_array($overview['readiness']) ? $overview['readiness'] : [];
$stats = isset($overview['stats']) && is_array($overview['stats']) ? $overview['stats'] : [];
$ui = isset($ui_workflow) && is_array($ui_workflow) ? $ui_workflow : [];
$financeEnabled = !empty($ui['finance_enabled']) || !empty($finance_enabled);

$month = isset($selectedMonth) ? (string) $selectedMonth : date('Y-m-01');
$monthLabel = isset($selectedMonthLabel) ? (string) $selectedMonthLabel : date('M Y', strtotime($month));
$runId = (int) ($run['id'] ?? 0);
$runStatus = (string) ($run['status'] ?? 'not_started');
$paymentStatus = (string) ($run['payment_status'] ?? 'pending');
$erpStatus = (string) ($run['erp_status'] ?? 'not_sent');

$payrollNav = [
    ['label' => 'Overview', 'slug' => 'payroll-overview', 'icon' => 'layout-dashboard'],
    ['label' => 'Salary Structure', 'slug' => 'salary-structure', 'icon' => 'wallet-cards'],
    ['label' => 'Process Payroll', 'slug' => 'process-payroll', 'icon' => 'calculator'],
    ['label' => 'Review', 'slug' => 'payroll-review', 'icon' => 'badge-check'],
    ['label' => 'Records', 'slug' => 'payroll-records', 'icon' => 'history'],
];
$activePayrollSlug = 'process-payroll';

$urls = [
    'generate' => pp_site_url('hrms/admin/payroll/generate-draft'),
    'lock' => pp_site_url('hrms/admin/payroll/lock'),
    'demoPayment' => pp_site_url('hrms/admin/payroll/demo-payment'),
    'payslips' => pp_site_url('hrms/admin/payroll/generate-payslips'),
    'release' => pp_site_url('hrms/admin/payroll/release-payslips'),
];

$canGenerate = !empty($ui['can_generate_draft']);
$canLock = !empty($ui['can_lock']);
$canDemoPay = !empty($ui['show_demo_payment']);
$canPayslips = !empty($ui['can_generate_payslips']);
$canRelease = !empty($ui['can_release_payslips']);
$sentToFinance = !empty($ui['sent_to_finance']);
$isPaid = !empty($ui['is_paid']);
$uiContextPanel = isset($ui['ui_context_panel']) && is_array($ui['ui_context_panel']) ? $ui['ui_context_panel'] : null;
$uiPrimaryAction = isset($ui['ui_primary_action']) && is_array($ui['ui_primary_action']) ? $ui['ui_primary_action'] : null;
$uiFinanceStatusLabel = (string) ($ui['ui_finance_status_label'] ?? pp_label($erpStatus));
$canReview = $runId > 0 && !$isPaid;
$uiStatusLabel = (string) ($ui['ui_status_label'] ?? pp_label($runStatus));

$hasBlocker = false;
$hasWarning = false;
foreach ($readiness as $readyRow) {
    if (($readyRow['status'] ?? '') === 'blocked') {
        $hasBlocker = true;
    }
    if (($readyRow['status'] ?? '') === 'warning') {
        $hasWarning = true;
    }
}

$chipTone = 'var(--ems-muted)';
$chipLabel = pp_label($runStatus);
if (in_array($runStatus, ['draft', 'calculated'], true)) { $chipTone = 'var(--ems-blue)'; $chipLabel = 'Draft Ready'; }
if ($runStatus === 'locked') { $chipTone = 'var(--ems-orange)'; $chipLabel = 'Locked'; }
if (in_array($paymentStatus, ['paid', 'partially_paid'], true)) { $chipTone = 'var(--ems-primary)'; $chipLabel = pp_label($paymentStatus); }
if ($paymentStatus === 'failed' || $runStatus === 'failed') { $chipTone = 'var(--ems-red)'; $chipLabel = 'Failed'; }

$totalEmployees = (int) ($run['total_employees'] ?? ($stats['active_employees'] ?? 0));
$grossTotal = (float) ($run['gross_total'] ?? 0);
$deductionTotal = (float) ($run['deduction_total'] ?? 0);
$bonusTotal = (float) ($run['bonus_total'] ?? 0);
$overtimeTotal = (float) ($run['overtime_total'] ?? 0);
$netTotal = (float) ($run['net_payable_total'] ?? 0);
$employerTotal = (float) ($run['employer_contribution_total'] ?? 0);
?>

<section class="ppd" data-process-demo data-run-id="<?= $runId; ?>" data-month="<?= esc($month); ?>">
    <style>
        .ppd, .ppd * { box-sizing: border-box; }
        .ppd {
            --ppd-bg: var(--ems-surface);
            --ppd-soft: var(--ems-surface-soft);
            --ppd-control: var(--ems-control-bg);
            --ppd-hover: var(--ems-control-hover-bg);
            --ppd-border: var(--ems-border-card);
            --ppd-border-soft: var(--ems-border-light);
            --ppd-border-control: var(--ems-border-control);
            --ppd-text: var(--ems-text);
            --ppd-deep: var(--ems-text-deep);
            --ppd-muted: var(--ems-muted);
            --ppd-primary: var(--ems-primary);
            --ppd-primary-soft: var(--ems-primary-soft);
            --ppd-gradient: var(--ems-primary-gradient);
            --ppd-blue: var(--ems-blue);
            --ppd-orange: var(--ems-orange);
            --ppd-red: var(--ems-red);
            --ppd-green: var(--ems-green);
            --ppd-purple: var(--ems-purple);
            --ppd-shadow: var(--ems-shadow-card);
            --ppd-shadow-hover: var(--ems-shadow-card-hover);
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow-x: clip;
            display: grid;
            gap: 18px;
            color: var(--ppd-text);
        }
        .ppd i[data-lucide], .ppd svg { width: 16px; height: 16px; stroke-width: 2.25; flex: 0 0 auto; }

        /* Payroll top navigation aligned with payroll-overview.php */
        .payroll-nav {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            border: 1px solid var(--ppd-border);
            border-radius: 16px;
            background: var(--ppd-soft);
            box-shadow: var(--ppd-shadow);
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
            border-radius: 12px;
            color: var(--ppd-muted);
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            text-decoration: none;
            transition: background .16s ease, color .16s ease, transform .16s ease;
        }
        .payroll-nav a:hover { background: var(--ppd-hover); color: var(--ppd-deep); transform: translateY(-1px); }
        .payroll-nav a.active { background: var(--ppd-bg); color: var(--ppd-primary); box-shadow: var(--ppd-shadow); }
        .payroll-nav a i[data-lucide] { width: 15px; height: 15px; }

        .ppd-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .ppd-title { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .ppd-title-icon { width: 56px; height: 56px; border-radius: 18px; display: grid; place-items: center; color: var(--ppd-primary); background: var(--ppd-primary-soft); border: 1px solid color-mix(in srgb, var(--ppd-primary) 18%, var(--ppd-border)); }
        .ppd-title-icon svg { width: 25px; height: 25px; }
        .ppd-title h1 { margin: 0; color: var(--ppd-deep); font-size: clamp(24px, 2.2vw, 32px); font-weight: 650; letter-spacing: -.035em; line-height: 1.05; }
        .ppd-title p { margin: 7px 0 0; color: var(--ppd-muted); font-size: 13px; font-weight: 550; line-height: 1.5; }
        .ppd-actions { display: flex; align-items: center; justify-content: flex-end; gap: 10px; flex-wrap: wrap; min-width: 0; }
        .ppd-month { min-height: 44px; display: inline-flex; align-items: center; gap: 8px; padding: 0 13px; border: 1px solid var(--ppd-border-control); border-radius: 14px; background: var(--ppd-bg); color: var(--ppd-deep); }
        .ppd-month input { border: 0; outline: 0; background: transparent; color: var(--ppd-deep); font-weight: 600; font-size: 13px; }
        .ppd-chip { min-height: 32px; padding: 0 12px; border-radius: 999px; display: inline-flex; align-items: center; gap: 7px; font-size: 12px; font-weight: 600; color: var(--tone); background: color-mix(in srgb, var(--tone) 10%, var(--ppd-bg)); border: 1px solid color-mix(in srgb, var(--tone) 18%, transparent); }
        .ppd-chip::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        .ppd-btn { min-height: 42px; border: 1px solid var(--ppd-border-control); border-radius: 14px; background: var(--ppd-bg); color: var(--ppd-deep); display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 0 14px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; transition: .18s ease; }
        .ppd-btn:hover:not(:disabled) { transform: translateY(-1px); background: var(--ppd-hover); box-shadow: var(--ppd-shadow-hover); }
        .ppd-btn:disabled { opacity: .45; cursor: not-allowed; }
        .ppd-btn.primary { color: var(--ems-surface); border-color: transparent; background: var(--ppd-gradient); box-shadow: var(--ppd-shadow); }
        .ppd-btn.soft { color: var(--ppd-primary); background: var(--ppd-primary-soft); border-color: color-mix(in srgb, var(--ppd-primary) 18%, var(--ppd-border)); }

        .ppd-steps { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
        .ppd-step { min-width: 0; min-height: 82px; padding: 14px; border-radius: 18px; background: var(--ppd-bg); border: 1px solid var(--ppd-border); box-shadow: var(--ppd-shadow); display: grid; align-content: space-between; gap: 10px; }
        .ppd-step-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .ppd-step-icon { width: 34px; height: 34px; border-radius: 13px; display: grid; place-items: center; color: var(--ppd-muted); background: var(--ppd-soft); }
        .ppd-step-state { font-size: 11px; font-weight: 600; color: var(--ppd-muted); }
        .ppd-step strong { color: var(--ppd-deep); font-size: 13px; font-weight: 620; }
        .ppd-step.done .ppd-step-icon, .ppd-step.active .ppd-step-icon { color: var(--ppd-primary); background: var(--ppd-primary-soft); }
        .ppd-step.active { border-color: color-mix(in srgb, var(--ppd-primary) 25%, var(--ppd-border)); }

        .ppd-stats { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; }
        .ppd-stat { min-width: 0; min-height: 110px; border: 1px solid var(--ppd-border); border-radius: 20px; background: var(--ppd-bg); box-shadow: var(--ppd-shadow); padding: 16px; display: grid; align-content: space-between; gap: 9px; overflow: hidden; }
        .ppd-stat span { color: var(--ppd-muted); font-size: 12px; font-weight: 600; }
        .ppd-stat strong { color: var(--ppd-deep); font-size: clamp(18px, 1.8vw, 25px); font-weight: 650; letter-spacing: -.04em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ppd-stat small { color: var(--tone, var(--ppd-primary)); font-size: 11.5px; font-weight: 600; }

        .ppd-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(320px, .75fr); gap: 16px; align-items: start; }
        .ppd-card { min-width: 0; border: 1px solid var(--ppd-border); border-radius: 22px; background: var(--ppd-bg); box-shadow: var(--ppd-shadow); padding: 18px; overflow: hidden; }
        .ppd-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; }
        .ppd-card h2 { margin: 0; color: var(--ppd-deep); font-size: 15px; font-weight: 650; letter-spacing: -.015em; display: flex; gap: 8px; align-items: center; }
        .ppd-note { margin: 5px 0 0; color: var(--ppd-muted); font-size: 12px; font-weight: 550; line-height: 1.45; }
        .ppd-action-panel { display: grid; gap: 12px; }
        .ppd-action-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px; align-items: end; }
        .ppd-field { display: grid; gap: 6px; min-width: 0; }
        .ppd-field label { color: var(--ppd-muted); font-size: 12px; font-weight: 600; }
        .ppd-select, .ppd-input { width: 100%; min-width: 0; min-height: 42px; border: 1px solid var(--ppd-border-control); border-radius: 13px; background: var(--ppd-control); color: var(--ppd-deep); padding: 0 12px; font-size: 13px; font-weight: 600; outline: 0; }
        .ppd-action-buttons { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .ppd-action-buttons .ppd-btn { width: 100%; }
        .ppd-readiness { display: grid; gap: 9px; }
        .ppd-ready-row { display: grid; grid-template-columns: 36px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 11px; border-radius: 15px; border: 1px solid var(--ppd-border-soft); background: var(--ppd-soft); }
        .ppd-ready-ico { width: 34px; height: 34px; border-radius: 13px; display: grid; place-items: center; color: var(--tone); background: color-mix(in srgb, var(--tone) 10%, var(--ppd-bg)); }
        .ppd-ready-row b { display: block; color: var(--ppd-deep); font-size: 12.5px; font-weight: 620; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ppd-ready-row small { display: block; margin-top: 2px; color: var(--ppd-muted); font-size: 11.5px; font-weight: 550; }

        .ppd-table-wrap { width: 100%; max-width: 100%; overflow-x: hidden; }
        .ppd-table { width: 100%; border-collapse: separate; border-spacing: 0 8px; table-layout: fixed; }
        .ppd-table th { text-align: left; color: var(--ppd-muted); font-size: 10.5px; font-weight: 650; text-transform: uppercase; letter-spacing: .035em; padding: 0 9px 5px; }
        .ppd-table td { background: var(--ppd-bg); border-top: 1px solid var(--ppd-border); border-bottom: 1px solid var(--ppd-border); color: var(--ppd-text); padding: 11px 9px; font-size: 12px; font-weight: 550; vertical-align: middle; overflow-wrap: anywhere; }
        .ppd-table td:first-child { border-left: 1px solid var(--ppd-border); border-radius: 14px 0 0 14px; }
        .ppd-table td:last-child { border-right: 1px solid var(--ppd-border); border-radius: 0 14px 14px 0; }
        .ppd-emp { display: flex; align-items: center; gap: 10px; min-width: 0; }
        .ppd-avatar { width: 36px; height: 36px; border-radius: 13px; display: grid; place-items: center; flex: 0 0 auto; color: var(--ppd-primary); background: var(--ppd-primary-soft); font-weight: 650; }
        .ppd-emp b { display: block; color: var(--ppd-deep); font-weight: 620; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ppd-emp small { display: block; color: var(--ppd-muted); font-size: 11px; margin-top: 2px; }
        .ppd-pill { display: inline-flex; align-items: center; min-height: 24px; padding: 0 8px; border-radius: 999px; color: var(--tone); background: color-mix(in srgb, var(--tone) 10%, var(--ppd-bg)); border: 1px solid color-mix(in srgb, var(--tone) 18%, transparent); font-size: 11px; font-weight: 600; white-space: nowrap; }
        .ppd-empty { padding: 28px; text-align: center; color: var(--ppd-muted); font-size: 13px; font-weight: 600; border: 1px dashed var(--ppd-border); border-radius: 18px; background: var(--ppd-soft); }
        .ppd-toast { position: fixed; right: 24px; bottom: 24px; z-index: 25000; display: none; max-width: 360px; padding: 13px 15px; border-radius: 16px; background: var(--ppd-bg); color: var(--ppd-deep); border: 1px solid var(--ppd-border); box-shadow: var(--ppd-shadow-hover); font-size: 13px; font-weight: 600; }
        .ppd-toast.show { display: block; }
        .ppd-toast.error { color: var(--ppd-red); }

        @media (max-width: 1280px) {
            .ppd-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ppd-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 860px) {
            .ppd-head { flex-direction: column; }
            .ppd-actions, .ppd-actions .ppd-btn, .ppd-month { width: 100%; }
            .ppd-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ppd-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .ppd-action-row, .ppd-action-buttons { grid-template-columns: 1fr; }
            .ppd-table thead { display: none; }
            .ppd-table, .ppd-table tbody, .ppd-table tr, .ppd-table td { display: block; width: 100%; }
            .ppd-table tr { background: var(--ppd-bg); border: 1px solid var(--ppd-border); border-radius: 18px; padding: 10px; margin-bottom: 10px; }
            .ppd-table td { border: 0 !important; border-radius: 0 !important; padding: 8px 4px; }
            .ppd-table td::before { content: attr(data-label); display: block; color: var(--ppd-muted); font-size: 10px; font-weight: 650; text-transform: uppercase; margin-bottom: 3px; }
        }
        @media (max-width: 520px) {
            .ppd-stats, .ppd-steps { grid-template-columns: 1fr; }
            .ppd-title { align-items: flex-start; }
            .ppd-title-icon { width: 50px; height: 50px; }
        }


        /* =========================================================
           UI refinement patch — ERP preference alignment
           Scope: Process Payroll only
           ========================================================= */
        .ppd {
            --ppd-radius-xs: 5px;
            --ppd-radius-sm: 6px;
            --ppd-radius-md: 8px;
            font-family: "Outfit", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            overflow-x: hidden;
        }

        .ppd :where(h1, h2, h3, strong, .ppd-stat strong, .ppd-emp b) {
            font-weight: 600 !important;
        }

        .ppd :where(.payroll-nav, .ppd-head, .ppd-step, .ppd-stat, .ppd-card, .ppd-ready-row, .ppd-empty) {
            border-radius: var(--ppd-radius-md) !important;
        }

        .ppd :where(.ppd-title-icon, .ppd-step-icon, .ppd-ready-ico, .ppd-avatar) {
            border-radius: var(--ppd-radius-md) !important;
        }

        .ppd :where(.ppd-btn, .ppd-month, .ppd-select, .ppd-input, .ppd-toast) {
            border-radius: var(--ppd-radius-sm) !important;
        }

        .ppd :where(.ppd-chip, .ppd-pill) {
            border-radius: var(--ppd-radius-xs) !important;
        }

        .ppd-steps,
        .ppd-stats,
        .ppd-grid {
            align-items: stretch;
            min-width: 0;
        }

        .ppd-card {
            display: flex;
            flex-direction: column;
            min-height: 0;
        }

        .ppd-action-panel,
        .ppd-readiness {
            min-height: 0;
        }

        .ppd-readiness {
            max-height: 330px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .ppd-table-wrap {
            max-height: 430px;
            overflow: auto;
        }

        .ppd-table {
            min-width: 900px;
        }

        .ppd-btn.primary {
            color: var(--ems-surface);
            box-shadow: var(--ppd-shadow);
        }

        @media (max-width: 860px) {
            .ppd-head {
                display: grid;
                gap: 12px;
            }
            .ppd-actions {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr;
            }
            .ppd-btn,
            .ppd-month {
                width: 100%;
                justify-content: center;
            }
            .ppd-table-wrap {
                max-height: 460px;
                overflow: visible;
            }
            .ppd-table tr {
                border-radius: var(--ppd-radius-md) !important;
            }
            .ppd-readiness {
                max-height: 300px;
            }
        }

        @media (max-width: 520px) {
            .ppd-title {
                align-items: flex-start;
            }
            .ppd-title-icon {
                width: 44px !important;
                height: 44px !important;
            }
            .ppd-title h1 {
                font-size: 21px;
            }
            .payroll-nav a {
                min-height: 34px;
                padding: 0 10px;
                font-size: 12px;
                border-radius: var(--ppd-radius-sm) !important;
            }
        }

    </style>

    <nav class="payroll-nav" aria-label="Payroll navigation">
        <?php foreach ($payrollNav as $nav): ?>
            <a href="#<?= esc($nav['slug']); ?>" class="<?= $nav['slug'] === $activePayrollSlug ? 'active' : ''; ?>" data-route="<?= esc($nav['slug']); ?>">
                <i data-lucide="<?= esc($nav['icon']); ?>"></i>
                <span><?= esc($nav['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <header class="ppd-head">
        <div class="ppd-title">
            <span class="ppd-title-icon"><i data-lucide="calculator"></i></span>
            <div>
                <h1>Process Payroll</h1>
                <p><?= $financeEnabled
                    ? 'Calculate payroll for ' . esc($monthLabel) . ', submit for approval, then continue to Payroll Review for Finance handoff.'
                    : 'Calculate payroll for ' . esc($monthLabel) . ' and use Demo Payment for local testing without Finance.'; ?></p>
            </div>
        </div>
        <div class="ppd-actions">
            <label class="ppd-month">
                <i data-lucide="calendar"></i>
                <input type="month" data-ppd-month value="<?= esc(substr($month, 0, 7)); ?>" aria-label="Payroll month">
            </label>
            <span class="ppd-chip" style="--tone:<?= esc($chipTone); ?>"><?= esc($isPaid ? pp_label($paymentStatus) : $uiStatusLabel); ?></span>
            <?php if ($financeEnabled && $runId > 0): ?>
                <span class="ppd-chip" style="--tone:var(--ppd-blue)"><?= esc($uiFinanceStatusLabel); ?></span>
            <?php endif; ?>
            <a class="ppd-btn" href="#payroll-records"><i data-lucide="history"></i> Records</a>
        </div>
    </header>

    <?php if ($uiContextPanel): ?>
        <div class="ppd-card" style="border-color: color-mix(in srgb, var(--ppd-primary) 20%, var(--ppd-border));">
            <div class="ppd-card-head">
                <div>
                    <h2><i data-lucide="arrow-right-circle"></i> <?= esc($uiContextPanel['title'] ?? 'Next step'); ?></h2>
                    <p class="ppd-note"><?= esc($uiContextPanel['message'] ?? ''); ?></p>
                </div>
                <?php if (!empty($uiContextPanel['target'])): ?>
                    <a class="ppd-btn primary" href="#<?= esc($uiContextPanel['target']); ?>"><i data-lucide="arrow-right"></i> <?= esc($uiContextPanel['target_label'] ?? 'Continue'); ?></a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <section class="ppd-steps" aria-label="Payroll workflow">
        <?php if (empty($steps)): ?>
            <?php $steps = [
                ['label' => 'Validate', 'icon' => 'shield-check', 'state' => $runId > 0 ? 'done' : 'active'],
                ['label' => 'Calculate Draft', 'icon' => 'calculator', 'state' => $runId > 0 ? 'active' : 'pending'],
                ['label' => 'Lock Payroll', 'icon' => 'lock-keyhole', 'state' => $runStatus === 'locked' ? 'active' : 'pending'],
                ['label' => 'Demo Payment', 'icon' => 'wallet-cards', 'state' => $paymentStatus === 'paid' ? 'done' : 'pending'],
                ['label' => 'Payslips', 'icon' => 'file-badge-2', 'state' => 'pending'],
            ]; ?>
        <?php endif; ?>
        <?php foreach ($steps as $step): ?>
            <article class="ppd-step <?= esc($step['state'] ?? 'pending'); ?>">
                <div class="ppd-step-top">
                    <span class="ppd-step-icon"><i data-lucide="<?= esc($step['icon'] ?? 'circle'); ?>"></i></span>
                    <span class="ppd-step-state"><?= esc(pp_label($step['state'] ?? 'pending')); ?></span>
                </div>
                <strong><?= esc($step['label'] ?? 'Step'); ?></strong>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="ppd-stats" aria-label="Payroll calculation totals">
        <article class="ppd-stat"><span>Employees</span><strong><?= $totalEmployees; ?></strong><small style="--tone:var(--ppd-primary)"><?= esc($monthLabel); ?></small></article>
        <article class="ppd-stat"><span>Gross Earnings</span><strong><?= pp_money($grossTotal); ?></strong><small style="--tone:var(--ppd-blue)">Earned gross</small></article>
        <article class="ppd-stat"><span>Deductions</span><strong><?= pp_money($deductionTotal); ?></strong><small style="--tone:var(--ppd-red)">PF, ESI, TDS, LOP</small></article>
        <article class="ppd-stat"><span>Bonus + OT</span><strong><?= pp_money($bonusTotal + $overtimeTotal); ?></strong><small style="--tone:var(--ppd-orange)">Rewards included</small></article>
        <article class="ppd-stat"><span>Employer Cost</span><strong><?= pp_money($employerTotal); ?></strong><small style="--tone:var(--ppd-purple)">Employer side</small></article>
        <article class="ppd-stat"><span>Net Payable</span><strong><?= pp_money($netTotal); ?></strong><small style="--tone:var(--ppd-green)"><?= $financeEnabled ? 'Payable to Finance' : 'Demo payable'; ?></small></article>
    </section>

    <section class="ppd-grid">
        <div class="ppd-card">
            <div class="ppd-card-head">
                <div>
                    <h2><i data-lucide="play-circle"></i> Calculation Actions</h2>
                    <p class="ppd-note"><?= $financeEnabled
                        ? 'Generate payroll here. Review, lock, and Finance handoff happen in Payroll Review.'
                        : 'Use this workspace to calculate payroll. Demo payment is available when Finance is disabled.'; ?></p>
                </div>
                <span class="ppd-chip" style="--tone:<?= $hasBlocker ? 'var(--ppd-red)' : ($hasWarning ? 'var(--ppd-orange)' : 'var(--ppd-green)'); ?>">
                    <?= $sentToFinance ? 'Sent to Finance' : ($hasBlocker ? 'Blockers' : ($hasWarning ? 'Warnings' : 'Ready')); ?>
                </span>
            </div>

            <div class="ppd-action-panel">
                <div class="ppd-action-row">
                    <div class="ppd-field">
                        <label>Payroll Month</label>
                        <input class="ppd-input" type="month" data-ppd-month-copy value="<?= esc(substr($month, 0, 7)); ?>" readonly>
                    </div>
                    <button type="button" class="ppd-btn primary" data-action="generate" <?= $canGenerate ? '' : 'disabled'; ?>><i data-lucide="calculator"></i> Generate / Recalculate Draft</button>
                </div>

                <div class="ppd-action-buttons">
                    <?php if ($canReview): ?>
                        <a class="ppd-btn soft" href="#payroll-review"><i data-lucide="badge-check"></i> Continue to Payroll Review</a>
                    <?php endif; ?>
                    <?php if ($isPaid): ?>
                        <a class="ppd-btn" href="#payroll-records"><i data-lucide="history"></i> View Payroll Records</a>
                    <?php endif; ?>
                </div>

                <?php if ($canDemoPay): ?>
                <div class="ppd-action-buttons" style="margin-top:8px;padding-top:12px;border-top:1px solid var(--ppd-border-soft);">
                    <button type="button" class="ppd-btn soft" data-action="demoPayment"><i data-lucide="wallet-cards"></i> Demo Payment (Local Only)</button>
                </div>
                <div class="ppd-field">
                    <label>Demo Payment Result</label>
                    <select class="ppd-select" data-demo-mode>
                        <option value="success">Success — mark all employees paid</option>
                        <option value="partial">Partial — fail a few employees</option>
                        <option value="fail">Fail — mark all payments failed</option>
                    </select>
                    <p class="ppd-note" style="margin-top:6px;">Demo Payment simulates payment inside HRMS. It is not a real Finance payment.</p>
                </div>
                <?php elseif ($financeEnabled && !$isPaid): ?>
                <p class="ppd-note" style="margin-top:8px;">Payment is handled by Finance after you send payroll from Payroll Review.</p>
                <?php endif; ?>
            </div>
        </div>

        <aside class="ppd-card">
            <div class="ppd-card-head">
                <div>
                    <h2><i data-lucide="shield-check"></i> Readiness</h2>
                    <p class="ppd-note">Salary and attendance must be ready before calculation.</p>
                </div>
            </div>
            <div class="ppd-readiness">
                <?php if (!empty($readiness)): ?>
                    <?php foreach ($readiness as $row):
                        $rStatus = (string) ($row['status'] ?? 'ok');
                        $tone = $rStatus === 'ok' ? 'var(--ppd-green)' : ($rStatus === 'blocked' ? 'var(--ppd-red)' : 'var(--ppd-orange)');
                        $icon = $rStatus === 'ok' ? 'check' : ($rStatus === 'blocked' ? 'x-circle' : 'triangle-alert');
                    ?>
                        <div class="ppd-ready-row" style="--tone:<?= esc($tone); ?>">
                            <span class="ppd-ready-ico"><i data-lucide="<?= esc($icon); ?>"></i></span>
                            <div><b><?= esc($row['label'] ?? 'Check'); ?></b><small><?= esc($row['note'] ?? ''); ?></small></div>
                            <span class="ppd-pill" style="--tone:<?= esc($tone); ?>"><?= esc((string) ($row['value'] ?? '')); ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="ppd-empty">No readiness checks found.</div>
                <?php endif; ?>
            </div>
        </aside>
    </section>

    <section class="ppd-card">
        <div class="ppd-card-head">
            <div>
                <h2><i data-lucide="users"></i> Employee Payroll Preview</h2>
                <p class="ppd-note">Generated rows show attendance impact, statutory deductions, and final payable.</p>
            </div>
            <?php if ($runId > 0): ?>
                <span class="ppd-chip" style="--tone:var(--ppd-blue)"><?= esc($run['payroll_code'] ?? $run['run_code'] ?? ('Run #' . $runId)); ?></span>
            <?php endif; ?>
        </div>
        <div class="ppd-table-wrap">
            <?php if (!empty($items)): ?>
                <table class="ppd-table">
                    <thead>
                        <tr>
                            <th style="width:24%">Employee</th>
                            <th>Attendance</th>
                            <th>Gross</th>
                            <th>Deductions</th>
                            <th>Bonus/OT</th>
                            <th>Net Payable</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item):
                            $name = (string) ($item['employee_name_snapshot'] ?? $item['display_name_snapshot'] ?? $item['display_name'] ?? 'Employee');
                            $code = (string) ($item['employee_code_snapshot'] ?? $item['employee_code'] ?? '');
                            $initial = strtoupper(substr($name, 0, 1));
                            $status = (string) ($item['payment_status'] ?? $item['status'] ?? 'calculated');
                            $tone = $status === 'paid' ? 'var(--ppd-green)' : ($status === 'failed' ? 'var(--ppd-red)' : 'var(--ppd-blue)');
                        ?>
                            <tr>
                                <td data-label="Employee"><div class="ppd-emp"><span class="ppd-avatar"><?= esc($initial); ?></span><div><b><?= esc($name); ?></b><small><?= esc($code); ?></small></div></div></td>
                                <td data-label="Attendance"><?= esc((string) ($item['payable_days'] ?? 0)); ?> / <?= esc((string) ($item['working_days'] ?? 0)); ?><br><small>Late <?= esc((string) ($item['late_days'] ?? 0)); ?> · Absent <?= esc((string) ($item['absent_days'] ?? 0)); ?></small></td>
                                <td data-label="Gross"><?= pp_money($item['gross_earnings'] ?? 0); ?><br><small>Monthly <?= pp_money($item['monthly_gross'] ?? 0); ?></small></td>
                                <td data-label="Deductions"><?= pp_money($item['employee_deduction_total'] ?? 0); ?><br><small>LOP <?= pp_money($item['lop_deduction'] ?? 0); ?></small></td>
                                <td data-label="Bonus/OT"><?= pp_money(((float) ($item['bonus_amount'] ?? 0)) + ((float) ($item['overtime_amount'] ?? 0))); ?></td>
                                <td data-label="Net Payable"><strong><?= pp_money($item['net_payable'] ?? 0); ?></strong></td>
                                <td data-label="Status"><span class="ppd-pill" style="--tone:<?= esc($tone); ?>"><?= esc(pp_label($status)); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="ppd-empty">No draft generated for this month. Click Generate Draft to calculate payroll.</div>
            <?php endif; ?>
        </div>
    </section>

    <div class="ppd-toast" data-ppd-toast></div>
    <script type="application/json" data-ppd-urls><?= json_encode($urls, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>
    <script>
        (function () {
            var root = document.querySelector('[data-process-demo]');
            if (!root || root.dataset.ready === '1') return;
            root.dataset.ready = '1';

            var urls = {};
            try { urls = JSON.parse((root.querySelector('[data-ppd-urls]') || {}).textContent || '{}'); } catch (e) { urls = {}; }
            var toast = root.querySelector('[data-ppd-toast]');
            var month = root.querySelector('[data-ppd-month]');
            var monthCopy = root.querySelector('[data-ppd-month-copy]');

            function showToast(message, error) {
                if (!toast) return;
                toast.textContent = message;
                toast.className = 'ppd-toast show' + (error ? ' error' : '');
                setTimeout(function () { toast.className = 'ppd-toast'; }, 3600);
            }

            function monthValue() {
                var value = month ? month.value : '';
                return value ? value + '-01' : '';
            }

            function reloadPage() {
                if (window.HRMSAdmin && typeof window.HRMSAdmin.loadPage === 'function') {
                    window.HRMSAdmin.loadPage('process-payroll');
                    return;
                }
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.renderCurrentRoute === 'function') {
                    window.HRMS_ADMIN.renderCurrentRoute();
                    return;
                }
                window.location.reload();
            }

            function post(url, data) {
                var body = new URLSearchParams();
                Object.keys(data).forEach(function (key) { body.append(key, data[key] || ''); });
                return fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: body
                }).then(function (response) {
                    return response.json().then(function (json) {
                        if (!response.ok || !json || json.success === false) {
                            throw new Error((json && json.message) || 'Request failed.');
                        }
                        return json;
                    });
                });
            }

            if (month && monthCopy) {
                month.addEventListener('change', function () {
                    monthCopy.value = month.value;
                    root.dataset.month = monthValue();
                });
            }

            root.addEventListener('click', function (event) {
                var button = event.target.closest('[data-action]');
                if (!button || button.disabled) return;

                var action = button.dataset.action;
                var url = urls[action];
                if (!url) return;

                var oldHtml = button.innerHTML;
                button.disabled = true;
                button.innerHTML = '<i data-lucide="loader-2"></i> Processing...';
                if (window.lucide) window.lucide.createIcons();

                post(url, {
                    run_id: root.dataset.runId || '0',
                    month: monthValue(),
                    demo_mode: (root.querySelector('[data-demo-mode]') || {}).value || 'success'
                }).then(function (json) {
                    showToast(json.message || 'Done.');
                    setTimeout(reloadPage, 700);
                }).catch(function (error) {
                    showToast(error.message || 'Unable to process request.', true);
                }).finally(function () {
                    button.disabled = false;
                    button.innerHTML = oldHtml;
                    if (window.lucide) window.lucide.createIcons();
                });
            });

            if (window.lucide) window.lucide.createIcons();
        })();
    </script>
</section>
