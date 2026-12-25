<?php
/**
 * HRMS Payroll Records
 * Historical payroll runs, employee results and payslips.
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
        return $ts ? date('d M Y', $ts) : 'Not set';
    }
}

if (!function_exists('hrms_record_datetime')) {
    function hrms_record_datetime($value) {
        $ts = strtotime((string) $value);
        return $ts ? date('d M Y, h:i A', $ts) : 'Not set';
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
        $status = strtolower(trim((string) $status));
        if (in_array($status, array('paid', 'released', 'completed', 'success', 'accepted'), true)) {
            return 'success';
        }
        if (in_array($status, array('partially_paid', 'generated', 'locked', 'calculated', 'processing', 'sent', 'erp_processing', 'sent_to_erp'), true)) {
            return 'info';
        }
        if (in_array($status, array('pending', 'draft', 'not_sent', 'not_started', 'not_required', 'queued'), true)) {
            return 'warning';
        }
        if (in_array($status, array('failed', 'rejected', 'cancelled'), true)) {
            return 'danger';
        }
        return 'muted';
    }
}

if (!function_exists('hrms_record_initials')) {
    function hrms_record_initials($name) {
        $name = trim((string) $name);
        if ($name === '') {
            return 'E';
        }
        $parts = preg_split('/\s+/', $name);
        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= strtoupper(substr($part, 0, 1));
            }
        }
        return $letters !== '' ? $letters : 'E';
    }
}

$runs = isset($runs) && is_array($runs) ? $runs : array();
$selectedRun = isset($selectedRun) && is_array($selectedRun) ? $selectedRun : array();
$items = isset($items) && is_array($items) ? $items : array();
$payslips = isset($payslips) && is_array($payslips) ? $payslips : array();
$stats = isset($stats) && is_array($stats) ? $stats : array();
$ui = isset($ui_workflow) && is_array($ui_workflow) ? $ui_workflow : array();
$financeExport = isset($finance_export) && is_array($finance_export) ? $finance_export : array();
$financeEnabled = !empty($finance_enabled) || !empty($ui['finance_enabled']);

$selectedRunId = (int) ($selectedRun['id'] ?? 0);
$selectedRunCode = (string) ($selectedRun['run_code'] ?? $selectedRun['payroll_code'] ?? ($selectedRunId > 0 ? 'RUN-' . $selectedRunId : 'No run selected'));
$selectedRunStatus = (string) ($selectedRun['status'] ?? 'not_started');
$selectedPaymentStatus = (string) ($selectedRun['payment_status'] ?? 'pending');

$canGeneratePayslips = !empty($ui['can_generate_payslips']);
$canReleasePayslips = !empty($ui['can_release_payslips']);

$financeRequestNo = (string) ($ui['finance_request_no'] ?? $financeExport['finance_request_no'] ?? $financeExport['request_no'] ?? '');
$financeStatusLabel = (string) ($ui['ui_finance_status_label'] ?? ($financeEnabled ? hrms_record_label($selectedRun['erp_status'] ?? 'not_sent') : 'Finance integration disabled'));

$paidPayslips = 0;
$releasedPayslips = 0;
foreach ($payslips as $payslip) {
    if (strtolower((string) ($payslip['status'] ?? '')) === 'released') {
        $releasedPayslips++;
    }
    if (in_array(strtolower((string) ($payslip['payment_status'] ?? '')), array('paid', 'partially_paid'), true)) {
        $paidPayslips++;
    }
}

$endpoints = array(
    'details' => hrms_record_site_url('hrms/admin/payroll/run-details/'),
    'generatePayslips' => hrms_record_site_url('hrms/admin/payroll/generate-payslips'),
    'releasePayslips' => hrms_record_site_url('hrms/admin/payroll/release-payslips'),
    'payslipDetails' => hrms_record_site_url('hrms/admin/payroll/payslip-details/'),
    'payslipDownload' => hrms_record_site_url('hrms/admin/payroll/payslip-download/'),
);
?>

<section class="erp-page payroll-records-page"
         data-records-page
         data-selected-run-id="<?= $selectedRunId; ?>"
         data-finance-enabled="<?= $financeEnabled ? '1' : '0'; ?>"
         data-endpoints='<?= esc(json_encode($endpoints)); ?>'>
    <style>
        .payroll-records-page{
            width:100%;
            max-width:1440px;
            min-width:0;
            margin:0 auto;
            gap:1rem;
            overflow-x:hidden;
            color:var(--ems-text)
        }
        .payroll-records-page *,
        .payroll-records-page *::before,
        .payroll-records-page *::after{box-sizing:border-box}
        .payroll-records-page button,
        .payroll-records-page input,
        .payroll-records-page select{font:inherit}
        .payroll-records-page a{text-decoration:none}

        .pr-head-copy{display:flex;align-items:flex-start;gap:.875rem;min-width:0}
        .pr-head-icon{
            width:2.25rem;height:2.25rem;flex:0 0 2.25rem;
            display:grid;place-items:center;
            border:1px solid var(--ems-border-card);
            border-radius:8px;
            background:var(--ems-surface-soft);
            color:var(--ems-blue)
        }
        .pr-head-icon svg{width:.95rem;height:.95rem}
        .pr-actions{display:flex;align-items:center;gap:.5rem;flex-wrap:wrap}

        .pr-btn{
            min-height:2.5rem;
            padding:0 .875rem;
            border:1px solid var(--ems-border-control);
            border-radius:6px;
            background:var(--ems-control-bg);
            color:var(--ems-text-deep);
            display:inline-flex;align-items:center;justify-content:center;gap:.42rem;
            font-size:.8125rem;font-weight:600;
            cursor:pointer
        }
        .pr-btn:hover{background:var(--ems-control-hover-bg)}
        .pr-btn.primary{
            border-color:var(--ems-primary);
            background:var(--ems-primary);
            color:var(--ems-on-primary)
        }
        .pr-btn.primary:hover{
            border-color:var(--ems-primary-dark);
            background:var(--ems-primary-dark);
            color:var(--ems-on-primary)
        }
        .pr-btn:disabled{
            cursor:not-allowed;
            opacity:1;
            border-color:var(--ems-border-control);
            background:var(--ems-surface-soft);
            color:var(--ems-muted)
        }
        .pr-btn svg{width:.92rem;height:.92rem}

        .pr-kpis{
            grid-template-columns:repeat(5,minmax(0,1fr));
            gap:.75rem
        }
        .pr-kpi{
            min-height:5.8rem;
            position:relative;
            padding:.875rem 1rem
        }
        .pr-kpi>div{min-width:0;display:grid;gap:.12rem;padding-right:2.5rem}
        .pr-kpi .erp-kpi-label{font-size:.6875rem;font-weight:600}
        .pr-kpi .erp-kpi-value{
            font-size:1.375rem;font-weight:600;line-height:1.12;letter-spacing:-.02em
        }
        .pr-kpi .erp-kpi-note{
            margin-top:.1rem;
            color:var(--ems-muted);
            font-size:.75rem;
            line-height:1.3;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }
        .pr-kpi-icon{
            position:absolute;top:.875rem;right:.875rem;
            width:2.125rem;height:2.125rem;
            display:grid;place-items:center;border-radius:8px
        }
        .pr-kpi-icon svg{width:.95rem;height:.95rem}
        .pr-kpi-icon.blue{background:var(--ems-blue-soft);color:var(--ems-blue)}
        .pr-kpi-icon.green{background:var(--ems-green-soft);color:var(--ems-green)}
        .pr-kpi-icon.orange{background:var(--ems-orange-soft);color:var(--ems-orange)}
        .pr-kpi-icon.red{background:var(--ems-red-soft);color:var(--ems-red)}

        .pr-card{
            min-width:0;
            border:1px solid var(--ems-border-card);
            border-radius:8px;
            background:var(--ems-surface);
            overflow:hidden
        }
        .pr-card-head{
            min-height:3.35rem;
            padding:.72rem .85rem;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;align-items:center;justify-content:space-between;gap:.7rem;
            flex-wrap:wrap
        }
        .pr-card-head>div{min-width:0}
        .pr-card-head strong{
            display:block;color:var(--ems-text-deep);font-size:.8125rem;font-weight:600
        }
        .pr-card-head span{
            display:block;margin-top:.06rem;color:var(--ems-muted);font-size:.6875rem;line-height:1.35
        }
        .pr-card-body{padding:.85rem}

        .pr-filter-row{
            display:grid;
            grid-template-columns:minmax(16rem,1fr) minmax(11rem,.3fr);
            gap:.65rem;
            padding:.75rem .85rem;
            border-bottom:1px solid var(--ems-border-light)
        }
        .pr-input,.pr-select{
            width:100%;height:2.5rem;min-width:0;
            border:1px solid var(--ems-border-control);
            border-radius:6px;
            background:var(--ems-control-bg);
            color:var(--ems-text);
            padding:0 .7rem;
            font-size:.8125rem
        }
        .pr-input:focus,.pr-select:focus{
            outline:0;border-color:var(--ems-border-focus)
        }

        .pr-runs-wrap{
            max-height:21rem;
            overflow-y:auto;
            overflow-x:hidden;
            scrollbar-width:thin
        }
        .pr-runs{
            width:100%;
            min-width:0;
            table-layout:fixed;
            border-collapse:collapse
        }
        .pr-runs th{
            padding:.58rem .72rem;
            border-bottom:1px solid var(--ems-border-light);
            background:var(--ems-surface-soft);
            color:var(--ems-muted);
            font-size:.625rem;font-weight:600;
            text-align:left;text-transform:uppercase;letter-spacing:.02em
        }
        .pr-runs td{
            padding:.65rem .72rem;
            border-bottom:1px solid var(--ems-border-light);
            color:var(--ems-text);
            font-size:.75rem;
            vertical-align:middle
        }
        .pr-runs tbody tr{cursor:pointer}
        .pr-runs tbody tr:hover td{background:var(--ems-control-hover-bg)}
        .pr-runs tbody tr.active td{background:var(--ems-primary-soft)}
        .pr-runs tbody tr.active td:first-child{box-shadow:inset 3px 0 0 var(--ems-primary)}
        .pr-runs tbody tr:last-child td{border-bottom:0}
        .pr-run-main{
            display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:600;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }
        .pr-run-sub{
            display:block;margin-top:.06rem;color:var(--ems-muted);font-size:.625rem;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }
        .pr-runs th:nth-child(1),.pr-runs td:nth-child(1){width:16%}
        .pr-runs th:nth-child(2),.pr-runs td:nth-child(2){width:21%}
        .pr-runs th:nth-child(3),.pr-runs td:nth-child(3){width:9%}
        .pr-runs th:nth-child(4),.pr-runs td:nth-child(4){width:15%}
        .pr-runs th:nth-child(5),.pr-runs td:nth-child(5){width:15%}
        .pr-runs th:nth-child(6),.pr-runs td:nth-child(6){width:12%}
        .pr-runs th:nth-child(7),.pr-runs td:nth-child(7){width:12%}

        .pr-chip{
            min-height:1.5rem;
            padding:0 .45rem;
            border:1px solid var(--ems-border-light);
            border-radius:5px;
            background:var(--ems-surface-soft);
            color:var(--ems-muted);
            display:inline-flex;align-items:center;
            font-size:.6875rem;font-weight:600;
            white-space:nowrap
        }
        .pr-chip.success{background:var(--ems-green-soft);color:var(--ems-green);border-color:transparent}
        .pr-chip.info{background:var(--ems-blue-soft);color:var(--ems-blue);border-color:transparent}
        .pr-chip.warning{background:var(--ems-orange-soft);color:var(--ems-orange);border-color:transparent}
        .pr-chip.danger{background:var(--ems-red-soft);color:var(--ems-red);border-color:transparent}

        .pr-selected-head{
            padding:.72rem .85rem;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;align-items:center;justify-content:space-between;gap:.75rem;
            flex-wrap:wrap
        }
        .pr-selected-title{min-width:0}
        .pr-selected-title small{
            display:block;color:var(--ems-blue);font-size:.625rem;font-weight:600;
            text-transform:uppercase;letter-spacing:.03em
        }
        .pr-selected-title strong{
            display:block;margin-top:.08rem;color:var(--ems-text-deep);
            font-size:.9rem;font-weight:600
        }
        .pr-selected-title span{
            display:block;margin-top:.08rem;color:var(--ems-muted);font-size:.6875rem
        }
        .pr-selected-status{display:flex;align-items:center;gap:.35rem;flex-wrap:wrap}

        .pr-tabs{
            min-height:3.35rem;
            padding:.42rem;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;align-items:center;gap:.35rem;
            overflow-x:auto;scrollbar-width:none
        }
        .pr-tabs::-webkit-scrollbar{display:none}
        .pr-tab{
            min-height:2.25rem;
            padding:0 .8rem;
            border:1px solid transparent;
            border-radius:6px;
            background:transparent;
            color:var(--ems-muted);
            display:inline-flex;align-items:center;gap:.45rem;
            font-size:.8125rem;font-weight:500;
            cursor:pointer;white-space:nowrap
        }
        .pr-tab.active{
            border-color:var(--ems-primary);
            background:var(--ems-primary);
            color:var(--ems-on-primary)
        }
        .pr-tab svg{width:.95rem;height:.95rem}
        .pr-tab-count{
            min-width:1.35rem;height:1.35rem;padding:0 .3rem;
            border-radius:5px;
            background:var(--ems-surface-soft);
            color:var(--ems-text-deep);
            display:inline-flex;align-items:center;justify-content:center;
            font-size:.625rem;font-weight:600
        }
        .pr-tab.active .pr-tab-count{
            background:var(--ems-on-primary);
            color:var(--ems-primary)
        }

        .pr-panel{display:none}
        .pr-panel.active{display:block}

        .pr-summary-grid{
            padding:.85rem;
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:.65rem
        }
        .pr-summary-box{
            min-width:0;
            padding:.7rem .75rem;
            border:1px solid var(--ems-border-light);
            border-radius:8px;
            background:var(--ems-surface-soft)
        }
        .pr-summary-box span{
            display:block;color:var(--ems-muted);font-size:.625rem
        }
        .pr-summary-box strong{
            display:block;margin-top:.12rem;color:var(--ems-text-deep);
            font-size:.8125rem;font-weight:600;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }

        .pr-summary-bottom{
            padding:0 .85rem .85rem;
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:.65rem
        }
        .pr-info-card{
            min-width:0;
            border:1px solid var(--ems-border-light);
            border-radius:8px;
            overflow:hidden
        }
        .pr-info-card h4{
            margin:0;padding:.62rem .72rem;
            border-bottom:1px solid var(--ems-border-light);
            color:var(--ems-text-deep);font-size:.75rem;font-weight:600
        }
        .pr-info-list{display:grid}
        .pr-info-row{
            min-height:2.6rem;
            padding:.5rem .72rem;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;align-items:center;justify-content:space-between;gap:.6rem
        }
        .pr-info-row:last-child{border-bottom:0}
        .pr-info-row span{color:var(--ems-muted);font-size:.625rem}
        .pr-info-row strong{
            min-width:0;max-width:65%;
            color:var(--ems-text-deep);font-size:.6875rem;font-weight:600;
            text-align:right;overflow-wrap:anywhere
        }

        .pr-panel-toolbar{
            padding:.72rem .85rem;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;align-items:center;justify-content:space-between;gap:.65rem;
            flex-wrap:wrap
        }
        .pr-panel-search{width:min(28rem,100%)}

        .pr-list-scroll{
            max-height:24rem;
            overflow-y:auto;
            overflow-x:hidden;
            scrollbar-width:thin
        }
        .pr-employee-head,
        .pr-employee-row{
            display:grid;
            grid-template-columns:minmax(12rem,1.55fr) minmax(8rem,.75fr) minmax(8rem,.75fr) minmax(8rem,.75fr) minmax(8rem,.75fr) minmax(7rem,.55fr);
            gap:.6rem;
            align-items:center
        }
        .pr-employee-head{
            min-height:2.65rem;
            padding:.5rem .85rem;
            border-bottom:1px solid var(--ems-border-light);
            background:var(--ems-surface-soft);
            color:var(--ems-muted);
            font-size:.625rem;font-weight:600;
            text-transform:uppercase;letter-spacing:.02em
        }
        .pr-employee-row{
            min-height:4.35rem;
            padding:.62rem .85rem;
            border-bottom:1px solid var(--ems-border-light);
            font-size:.75rem
        }
        .pr-employee-row:last-child{border-bottom:0}
        .pr-person{min-width:0;display:flex;align-items:center;gap:.55rem}
        .pr-avatar{
            width:2.125rem;height:2.125rem;flex:0 0 2.125rem;
            display:grid;place-items:center;
            border:1px solid var(--ems-border-light);
            border-radius:8px;
            background:var(--ems-surface-soft);
            color:var(--ems-text-deep);
            font-size:.65rem;font-weight:600
        }
        .pr-person>div,.pr-cell{min-width:0}
        .pr-person strong,.pr-cell strong{
            display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:600;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }
        .pr-person small,.pr-cell small{
            display:block;margin-top:.06rem;color:var(--ems-muted);font-size:.625rem;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }

        .pr-payslip-grid{
            padding:.85rem;
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:.55rem
        }
        .pr-payslip{
            min-width:0;
            min-height:4.2rem;
            padding:.62rem .7rem;
            border:1px solid var(--ems-border-light);
            border-radius:8px;
            background:var(--ems-surface);
            display:grid;
            grid-template-columns:minmax(0,1fr) auto;
            align-items:center;gap:.6rem;
            cursor:pointer
        }
        .pr-payslip:hover{background:var(--ems-control-hover-bg)}
        .pr-payslip>div{min-width:0}
        .pr-payslip strong{
            display:block;color:var(--ems-text-deep);font-size:.75rem;font-weight:600;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }
        .pr-payslip small{
            display:block;margin-top:.06rem;color:var(--ems-muted);font-size:.625rem;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis
        }

        .pr-empty{
            min-height:6rem;
            padding:1rem;
            display:grid;place-items:center;
            color:var(--ems-muted);
            font-size:.75rem;
            text-align:center
        }

        .pr-drawer-layer{
            position:fixed;inset:0;z-index:2700;
            width:100vw;height:100vh;height:100dvh;
            display:grid;
            grid-template-columns:minmax(0,1fr) minmax(34rem,38rem);
            overflow:hidden
        }
        .pr-drawer-layer[hidden]{display:none!important}
        .pr-drawer-backdrop{
            border:0;background:var(--ems-backdrop);cursor:default
        }
        .pr-drawer{
            width:100%;height:100%;min-width:0;min-height:0;
            display:grid;grid-template-rows:auto minmax(0,1fr) auto;
            border-left:1px solid var(--ems-border-card);
            background:var(--ems-surface);
            overflow:hidden
        }
        .pr-drawer-head{
            min-height:5rem;
            padding:.9rem 1rem;
            border-bottom:1px solid var(--ems-border-light);
            display:flex;align-items:flex-start;justify-content:space-between;gap:.8rem
        }
        .pr-drawer-head>div{min-width:0}
        .pr-drawer-kicker{
            display:block;color:var(--ems-blue);
            font-size:.65rem;font-weight:600;text-transform:uppercase;letter-spacing:.03em
        }
        .pr-drawer-head h3{
            margin:.1rem 0 0;color:var(--ems-text-deep);font-size:1rem;font-weight:600
        }
        .pr-drawer-head p{
            margin:.12rem 0 0;color:var(--ems-muted);font-size:.72rem;line-height:1.35
        }
        .pr-icon-btn{
            width:2.5rem;height:2.5rem;flex:0 0 2.5rem;
            border:1px solid var(--ems-border-control);
            border-radius:6px;background:var(--ems-control-bg);color:var(--ems-text-deep);
            display:grid;place-items:center;cursor:pointer
        }
        .pr-icon-btn svg{width:.92rem;height:.92rem}
        .pr-drawer-body{
            min-height:0;
            padding:.9rem .8rem 1.25rem 1rem;
            overflow-y:auto;overflow-x:hidden;
            overscroll-behavior-y:contain;
            scrollbar-width:thin;
            scrollbar-color:var(--ems-scroll-thumb) var(--ems-scroll-track)
        }
        .pr-drawer-body::-webkit-scrollbar{width:6px}
        .pr-drawer-body::-webkit-scrollbar-track{background:var(--ems-scroll-track)}
        .pr-drawer-body::-webkit-scrollbar-thumb{
            background:var(--ems-scroll-thumb);border-radius:5px
        }
        .pr-drawer-body::-webkit-scrollbar-button{display:none;width:0;height:0}
        .pr-drawer-body .payslip-snapshot{
            width:100%!important;max-width:100%!important;
            margin:0!important;padding:0!important;
            color:var(--ems-text)!important;
            font-family:"Outfit",var(--ems-font,system-ui)!important;
            background:transparent!important;
            overflow-wrap:anywhere!important
        }
        .pr-drawer-body .payslip-snapshot *{
            max-width:100%!important;
            box-sizing:border-box!important
        }
        .pr-drawer-foot{
            min-height:4.8rem;
            padding:.75rem 1rem max(.95rem,env(safe-area-inset-bottom));
            border-top:1px solid var(--ems-border-light);
            background:var(--ems-surface);
            display:flex;align-items:center;justify-content:space-between;gap:.7rem
        }
        .pr-drawer-foot span{
            min-width:0;color:var(--ems-muted);font-size:.65rem;line-height:1.35
        }
        .pr-drawer-foot strong{
            color:var(--ems-text-deep);font-size:.78rem;font-weight:600;white-space:nowrap
        }

        .pr-toast{
            position:fixed;right:1rem;bottom:1rem;z-index:2800;
            max-width:22rem;
            padding:.7rem .85rem;
            border:1px solid var(--ems-border-card);
            border-radius:6px;
            background:var(--ems-surface);
            color:var(--ems-text-deep);
            font-size:.75rem;
            transform:translateY(1rem);
            opacity:0;pointer-events:none;
            transition:opacity .16s ease,transform .16s ease
        }
        .pr-toast.show{opacity:1;transform:translateY(0)}
        .pr-toast.error{color:var(--ems-red)}

        @media(max-width:1180px){
            .pr-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}
            .pr-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .pr-payslip-grid{grid-template-columns:1fr}
        }
        @media(max-width:920px){
            .pr-employee-head{display:none}
            .pr-employee-row{
                grid-template-columns:repeat(2,minmax(0,1fr));
                gap:.45rem .8rem
            }
            .pr-person{grid-column:1/-1}
            .pr-drawer-layer{grid-template-columns:1fr}
            .pr-drawer-backdrop{display:none}
        }
        @media(max-width:760px){
            .pr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
            .pr-filter-row{grid-template-columns:1fr}
            .pr-summary-bottom{grid-template-columns:1fr}
            .pr-runs-wrap{max-height:none;overflow:visible}
            .pr-runs,.pr-runs tbody{display:block;width:100%}
            .pr-runs thead{display:none}
            .pr-runs tr{
                display:grid;
                grid-template-columns:repeat(2,minmax(0,1fr));
                gap:.35rem .7rem;
                padding:.65rem;
                border-bottom:1px solid var(--ems-border-light)
            }
            .pr-runs td{
                width:auto!important;padding:.18rem 0;border:0!important;background:transparent!important
            }
            .pr-runs td::before{
                content:attr(data-label);
                display:block;margin-bottom:.05rem;
                color:var(--ems-muted);font-size:.56rem;font-weight:600;text-transform:uppercase
            }
        }
        @media(max-width:560px){
            .pr-kpis{grid-template-columns:1fr}
            .pr-summary-grid{grid-template-columns:1fr}
            .pr-employee-row{grid-template-columns:1fr}
            .pr-person{grid-column:auto}
            .pr-actions,.pr-actions .pr-btn{width:100%}
            .pr-drawer-foot{align-items:flex-start;flex-direction:column}
        }
    </style>

    <header class="erp-page-hero">
        <div class="erp-page-hero-copy pr-head-copy">
            <span class="pr-head-icon"><i data-lucide="history"></i></span>
            <div>
                <span class="erp-page-eyebrow">Payroll</span>
                <h1 class="erp-page-title">Payroll Records</h1>
                <p class="erp-page-desc"><?= $financeEnabled ? 'Review historical payroll runs, employee results, Finance/payment status, and payslip release records.' : 'Review historical payroll runs, payment status, employee results, and payslip release records.'; ?></p>
            </div>
        </div>

        <div class="erp-page-actions pr-actions">
            <a href="#payroll" data-payroll-go="process" class="pr-btn"><i data-lucide="calculator"></i><span>Process Payroll</span></a>
            <button type="button" class="pr-btn primary" data-refresh-records><i data-lucide="refresh-cw"></i><span>Refresh</span></button>
        </div>
    </header>

    <section class="erp-kpi-grid pr-kpis" aria-label="Payroll records summary">
        <article class="erp-kpi pr-kpi">
            <div><span class="erp-kpi-label">Payroll Runs</span><strong class="erp-kpi-value"><?= (int) ($stats['runs'] ?? 0); ?></strong><span class="erp-kpi-note">Historical payroll cycles</span></div>
            <span class="pr-kpi-icon blue"><i data-lucide="list-checks"></i></span>
        </article>
        <article class="erp-kpi pr-kpi">
            <div><span class="erp-kpi-label">Paid Runs</span><strong class="erp-kpi-value"><?= (int) ($stats['paid_runs'] ?? 0); ?></strong><span class="erp-kpi-note">Payment-confirmed cycles</span></div>
            <span class="pr-kpi-icon green"><i data-lucide="circle-check-big"></i></span>
        </article>
        <article class="erp-kpi pr-kpi">
            <div><span class="erp-kpi-label">Payslips</span><strong class="erp-kpi-value"><?= (int) ($stats['payslips'] ?? 0); ?></strong><span class="erp-kpi-note">Generated payroll documents</span></div>
            <span class="pr-kpi-icon blue"><i data-lucide="file-badge-2"></i></span>
        </article>
        <article class="erp-kpi pr-kpi">
            <div><span class="erp-kpi-label">Net Processed</span><strong class="erp-kpi-value"><?= hrms_record_money($stats['net_total'] ?? 0); ?></strong><span class="erp-kpi-note">Historical net payable total</span></div>
            <span class="pr-kpi-icon green"><i data-lucide="indian-rupee"></i></span>
        </article>
        <article class="erp-kpi pr-kpi">
            <div><span class="erp-kpi-label">Failed Runs</span><strong class="erp-kpi-value"><?= (int) ($stats['failed_runs'] ?? 0); ?></strong><span class="erp-kpi-note">Payment processing failures</span></div>
            <span class="pr-kpi-icon <?= !empty($stats['failed_runs']) ? 'red' : 'green'; ?>"><i data-lucide="<?= !empty($stats['failed_runs']) ? 'triangle-alert' : 'shield-check'; ?>"></i></span>
        </article>
    </section>

    <section class="pr-card">
        <header class="pr-card-head">
            <div>
                <strong>Payroll Run History</strong>
                <span><?= $financeEnabled ? 'Select a historical run to inspect its final employee results, Finance status, and payslips.' : 'Select a historical run to inspect its final employee results, payment confirmation, and payslips.'; ?></span>
            </div>
            <span class="pr-chip info"><?= count($runs); ?> recent runs</span>
        </header>

        <div class="pr-filter-row">
            <input type="search" class="pr-input" data-run-search placeholder="Search month, run code, run status, payment status…">
            <select class="pr-select" data-run-filter>
                <option value="">All payment status</option>
                <option value="paid">Paid</option>
                <option value="partially_paid">Partially paid</option>
                <option value="processing">Processing</option>
                <option value="pending">Pending</option>
                <option value="failed">Failed</option>
            </select>
        </div>

        <div class="pr-runs-wrap">
            <?php if (!empty($runs)): ?>
                <table class="pr-runs" data-runs-table>
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Run</th>
                            <th>Employees</th>
                            <th>Gross</th>
                            <th>Net</th>
                            <th>Run Status</th>
                            <th>Payment</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($runs as $run):
                            $runId = (int) ($run['id'] ?? 0);
                            $runCode = (string) ($run['run_code'] ?? $run['payroll_code'] ?? ('RUN-' . $runId));
                            $searchText = strtolower(
                                hrms_record_month($run['payroll_month'] ?? '') . ' ' .
                                $runCode . ' ' .
                                ($run['status'] ?? '') . ' ' .
                                ($run['payment_status'] ?? '')
                            );
                            $filterStatus = strtolower((string) ($run['payment_status'] ?? 'pending'));
                        ?>
                            <tr data-run-id="<?= $runId; ?>"
                                data-search="<?= esc($searchText); ?>"
                                data-status="<?= esc($filterStatus); ?>"
                                class="<?= $runId === $selectedRunId ? 'active' : ''; ?>">
                                <td data-label="Month"><span class="pr-run-main"><?= esc(hrms_record_month($run['payroll_month'] ?? '')); ?></span><span class="pr-run-sub">Salary <?= esc(hrms_record_date($run['salary_date'] ?? '')); ?></span></td>
                                <td data-label="Run"><span class="pr-run-main"><?= esc($runCode); ?></span><span class="pr-run-sub">Created <?= esc(hrms_record_date($run['created_at'] ?? '')); ?></span></td>
                                <td data-label="Employees"><span class="pr-run-main"><?= (int) ($run['total_employees'] ?? 0); ?></span></td>
                                <td data-label="Gross"><span class="pr-run-main"><?= hrms_record_money($run['gross_earnings_total'] ?? $run['gross_total'] ?? 0); ?></span><span class="pr-run-sub">Ded. <?= hrms_record_money($run['deduction_total'] ?? $run['deductions_total'] ?? 0); ?></span></td>
                                <td data-label="Net"><span class="pr-run-main"><?= hrms_record_money($run['net_payable_total'] ?? 0); ?></span></td>
                                <td data-label="Run Status"><span class="pr-chip <?= esc(hrms_record_tone($run['status'] ?? '')); ?>"><?= esc(hrms_record_label($run['status'] ?? '')); ?></span></td>
                                <td data-label="Payment"><span class="pr-chip <?= esc(hrms_record_tone($run['payment_status'] ?? 'pending')); ?>"><?= esc(hrms_record_label($run['payment_status'] ?? 'pending')); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="pr-empty">No payroll runs are available yet. Complete a payroll run from Process Payroll first.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="pr-card" data-selected-workspace>
        <header class="pr-selected-head">
            <div class="pr-selected-title">
                <small>Selected payroll record</small>
                <strong data-selected-run-label><?= esc($selectedRunCode); ?></strong>
                <span data-selected-run-meta><?= $selectedRun ? esc(hrms_record_month($selectedRun['payroll_month'] ?? '') . ' · ' . (int) ($selectedRun['total_employees'] ?? 0) . ' employees') : 'Select a payroll run above.'; ?></span>
            </div>
            <div class="pr-selected-status">
                <span class="pr-chip <?= esc(hrms_record_tone($selectedRunStatus)); ?>" data-selected-run-status><?= esc(hrms_record_label($selectedRunStatus)); ?></span>
                <span class="pr-chip <?= esc(hrms_record_tone($selectedPaymentStatus)); ?>" data-selected-payment-status><?= esc(hrms_record_label($selectedPaymentStatus)); ?></span>
            </div>
        </header>

        <nav class="pr-tabs" aria-label="Selected payroll record sections">
            <button type="button" class="pr-tab active" data-record-tab="summary"><i data-lucide="layout-dashboard"></i><span>Run Summary</span></button>
            <button type="button" class="pr-tab" data-record-tab="employees"><i data-lucide="users"></i><span>Employee Results</span><span class="pr-tab-count" data-employee-count><?= count($items); ?></span></button>
            <button type="button" class="pr-tab" data-record-tab="payslips"><i data-lucide="file-badge-2"></i><span>Payslips</span><span class="pr-tab-count" data-payslip-count><?= count($payslips); ?></span></button>
        </nav>

        <section class="pr-panel active" data-record-panel="summary">
            <div class="pr-summary-grid" data-run-summary>
                <?php if ($selectedRun): ?>
                    <article class="pr-summary-box"><span>Employees</span><strong><?= (int) ($selectedRun['total_employees'] ?? 0); ?></strong></article>
                    <article class="pr-summary-box"><span>Gross Earnings</span><strong><?= hrms_record_money($selectedRun['gross_earnings_total'] ?? $selectedRun['gross_total'] ?? 0); ?></strong></article>
                    <article class="pr-summary-box"><span>Deductions</span><strong><?= hrms_record_money($selectedRun['deduction_total'] ?? $selectedRun['deductions_total'] ?? 0); ?></strong></article>
                    <article class="pr-summary-box"><span>Net Payable</span><strong><?= hrms_record_money($selectedRun['net_payable_total'] ?? 0); ?></strong></article>
                <?php else: ?>
                    <div class="pr-empty">Select a payroll run to view the record summary.</div>
                <?php endif; ?>
            </div>

            <div class="pr-summary-bottom">
                <article class="pr-info-card">
                    <h4>Run Record</h4>
                    <div class="pr-info-list" data-run-record-info>
                        <?php if ($selectedRun): ?>
                            <div class="pr-info-row"><span>Payroll month</span><strong><?= esc(hrms_record_month($selectedRun['payroll_month'] ?? '')); ?></strong></div>
                            <div class="pr-info-row"><span>Salary date</span><strong><?= esc(hrms_record_date($selectedRun['salary_date'] ?? '')); ?></strong></div>
                            <div class="pr-info-row"><span>Employer contributions</span><strong><?= hrms_record_money($selectedRun['employer_contribution_total'] ?? $selectedRun['employer_contributions_total'] ?? 0); ?></strong></div>
                            <div class="pr-info-row"><span>Created</span><strong><?= esc(hrms_record_datetime($selectedRun['created_at'] ?? '')); ?></strong></div>
                        <?php else: ?>
                            <div class="pr-empty">No run selected.</div>
                        <?php endif; ?>
                    </div>
                </article>

                <article class="pr-info-card">
                    <h4><?= $financeEnabled ? 'Finance & Payment' : 'Payment'; ?></h4>
                    <div class="pr-info-list" data-finance-info>
                        <?php if ($selectedRun): ?>
                            <?php if ($financeEnabled): ?>
                                <div class="pr-info-row"><span>Finance integration</span><strong>Enabled</strong></div>
                                <div class="pr-info-row"><span>Finance status</span><strong><?= esc($financeStatusLabel); ?></strong></div>
                                <div class="pr-info-row"><span>Finance request</span><strong><?= $financeRequestNo !== '' ? esc($financeRequestNo) : 'Not available'; ?></strong></div>
                            <?php else: ?>
                                <div class="pr-info-row"><span>Workflow</span><strong>Standalone HRMS</strong></div>
                                <div class="pr-info-row"><span>Payment date</span><strong><?= esc(hrms_record_date($selectedRun['payment_date'] ?? '')); ?></strong></div>
                                <div class="pr-info-row"><span>Reference</span><strong><?= !empty($selectedRun['payment_reference']) ? esc($selectedRun['payment_reference']) : '—'; ?></strong></div>
                            <?php endif; ?>
                            <div class="pr-info-row"><span>Payment status</span><strong><?= esc(hrms_record_label($selectedPaymentStatus)); ?></strong></div>
                        <?php else: ?>
                            <div class="pr-empty">No run selected.</div>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        </section>

        <section class="pr-panel" data-record-panel="employees">
            <div class="pr-panel-toolbar">
                <div>
                    <strong>Employee Payroll Results</strong>
                    <span data-items-note><?= !empty($items) ? count($items) . ' employee records in this run.' : 'No employee results available.'; ?></span>
                </div>
                <input type="search" class="pr-input pr-panel-search" data-employee-search placeholder="Search employee or code…">
            </div>

            <div class="pr-list-scroll">
                <div class="pr-employee-head">
                    <span>Employee</span><span>Attendance</span><span>Gross</span><span>Deductions</span><span>Net Payable</span><span>Payment</span>
                </div>
                <div data-items-list>
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $item):
                            $name = (string) ($item['display_name_snapshot'] ?? $item['employee_name_snapshot'] ?? 'Employee');
                            $code = (string) ($item['employee_code'] ?? $item['employee_code_snapshot'] ?? '');
                            $search = strtolower($name . ' ' . $code);
                            $workingDays = (float) ($item['working_days'] ?? 0);
                            $payableDays = (float) ($item['payable_days'] ?? 0);
                        ?>
                            <div class="pr-employee-row" data-employee-row data-user-id="<?= (int) ($item['user_id'] ?? 0); ?>" data-search="<?= esc($search); ?>">
                                <div class="pr-person">
                                    <span class="pr-avatar"><?= esc(hrms_record_initials($name)); ?></span>
                                    <div><strong><?= esc($name); ?></strong><small><?= esc($code); ?></small></div>
                                </div>
                                <div class="pr-cell"><strong><?= number_format($payableDays, 2); ?> / <?= number_format($workingDays, 2); ?></strong><small>Payable / working days</small></div>
                                <div class="pr-cell"><strong><?= hrms_record_money($item['earned_gross'] ?? $item['gross_earnings'] ?? 0); ?></strong><small>Calculated gross</small></div>
                                <div class="pr-cell"><strong><?= hrms_record_money($item['employee_deductions_total'] ?? $item['employee_deduction_total'] ?? 0); ?></strong><small>Employee deductions</small></div>
                                <div class="pr-cell"><strong><?= hrms_record_money($item['net_payable'] ?? 0); ?></strong><small>Final payable</small></div>
                                <div class="pr-cell"><span class="pr-chip <?= esc(hrms_record_tone($item['payment_status'] ?? 'pending')); ?>"><?= esc(hrms_record_label($item['payment_status'] ?? 'pending')); ?></span></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="pr-empty">No employee payroll results were found for this run.</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="pr-panel" data-record-panel="payslips">
            <div class="pr-panel-toolbar">
                <div>
                    <strong>Payslips</strong>
                    <span data-payslip-note><?php
                        if ($canGeneratePayslips) {
                            echo !empty($payslips) ? count($payslips) . ' payslips generated for this paid run.' : 'Payment is confirmed. Payslips can now be generated.';
                        } else {
                            echo 'Payslips become available after the payroll payment status is confirmed as Paid.';
                        }
                    ?></span>
                </div>
                <div class="pr-actions">
                    <button type="button" class="pr-btn" data-generate-payslips <?= ($selectedRunId && $canGeneratePayslips) ? '' : 'disabled'; ?>><i data-lucide="file-plus-2"></i><span>Generate</span></button>
                    <button type="button" class="pr-btn primary" data-release-payslips <?= ($selectedRunId && $canReleasePayslips) ? '' : 'disabled'; ?>><i data-lucide="send"></i><span>Release</span></button>
                </div>
            </div>

            <div class="pr-payslip-grid" data-payslip-list>
                <?php if (!empty($payslips)): ?>
                    <?php foreach ($payslips as $payslip):
                        $name = (string) ($payslip['display_name_snapshot'] ?? $payslip['employee_name_snapshot'] ?? 'Employee');
                        $status = (string) ($payslip['status'] ?? 'generated');
                    ?>
                        <article class="pr-payslip" data-payslip-id="<?= (int) ($payslip['id'] ?? 0); ?>" tabindex="0" role="button" aria-label="Open payslip for <?= esc($name); ?>">
                            <div>
                                <strong><?= esc($name); ?></strong>
                                <small><?= esc($payslip['payslip_number'] ?? ''); ?> · <?= esc(hrms_record_month($payslip['payslip_month'] ?? '')); ?> · Net <?= hrms_record_money($payslip['net_payable'] ?? 0); ?></small>
                            </div>
                            <span class="pr-chip <?= esc(hrms_record_tone($status)); ?>"><?= esc(hrms_record_label($status)); ?></span>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="pr-empty">No payslips have been generated for this payroll run.</div>
                <?php endif; ?>
            </div>
        </section>
    </section>

    <div class="pr-drawer-layer" data-payslip-drawer hidden>
        <button type="button" class="pr-drawer-backdrop" data-payslip-close aria-label="Close payslip details"></button>
        <aside class="pr-drawer" role="dialog" aria-modal="true" aria-labelledby="prPayslipTitle">
            <header class="pr-drawer-head">
                <div>
                    <span class="pr-drawer-kicker">Payroll payslip</span>
                    <h3 id="prPayslipTitle" data-payslip-title>Payslip</h3>
                    <p data-payslip-subtitle>Employee payroll document.</p>
                </div>
                <button type="button" class="pr-icon-btn" data-payslip-close aria-label="Close payslip"><i data-lucide="x"></i></button>
            </header>
            <div class="pr-drawer-body" data-payslip-body>
                <div class="pr-empty">Select a payslip to view its stored payroll snapshot.</div>
            </div>
            <footer class="pr-drawer-foot">
                <span data-payslip-meta></span>
                <div class="pr-tools"><strong data-payslip-net></strong><a class="pr-btn" data-payslip-download hidden><i data-lucide="download"></i><span>Download PDF</span></a></div>
            </footer>
        </aside>
    </div>

    <div class="pr-toast" data-records-toast></div>

    <script>
    (function(){
        var page=document.querySelector('[data-records-page]');
        if(!page||page.dataset.ready==='1')return;
        page.dataset.ready='1';

        var endpoints={};
        try{endpoints=JSON.parse(page.getAttribute('data-endpoints')||'{}')}catch(e){endpoints={}}

        var financeEnabled=page.getAttribute('data-finance-enabled')==='1';

        function money(value){
            var number=Number(value||0);
            return '₹'+number.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
        }

        function label(value){
            value=String(value||'Not set').replace(/_/g,' ');
            return value.replace(/\b\w/g,function(match){return match.toUpperCase()});
        }

        function monthLabel(value){
            if(!value)return 'Not set';
            var d=new Date(value);
            return isNaN(d.getTime())?'Not set':d.toLocaleDateString('en-IN',{month:'short',year:'numeric'});
        }

        function dateLabel(value){
            if(!value)return 'Not set';
            var d=new Date(value);
            return isNaN(d.getTime())?'Not set':d.toLocaleDateString('en-IN',{day:'2-digit',month:'short',year:'numeric'});
        }

        function dateTimeLabel(value){
            if(!value)return 'Not set';
            var d=new Date(value);
            return isNaN(d.getTime())?'Not set':d.toLocaleString('en-IN',{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'});
        }

        function tone(value){
            value=String(value||'').toLowerCase();
            if(['paid','released','completed','success','accepted'].indexOf(value)>=0)return 'success';
            if(['partially_paid','generated','locked','calculated','processing','sent','erp_processing','sent_to_erp'].indexOf(value)>=0)return 'info';
            if(['pending','draft','not_sent','not_started','not_required','queued'].indexOf(value)>=0)return 'warning';
            if(['failed','rejected','cancelled'].indexOf(value)>=0)return 'danger';
            return 'muted';
        }

        function esc(value){
            return String(value==null?'':value).replace(/[&<>"']/g,function(c){
                return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
            });
        }

        function showToast(message,isError){
            var toast=page.querySelector('[data-records-toast]');
            if(!toast)return;
            toast.textContent=message;
            toast.className='pr-toast show'+(isError?' error':'');
            window.clearTimeout(toast._timer);
            toast._timer=window.setTimeout(function(){toast.className='pr-toast'},3000);
        }

        function currentRunId(){
            return Number(page.getAttribute('data-selected-run-id')||0);
        }

        function openTab(name){
            page.querySelectorAll('[data-record-tab]').forEach(function(btn){
                btn.classList.toggle('active',btn.dataset.recordTab===name);
            });
            page.querySelectorAll('[data-record-panel]').forEach(function(panel){
                panel.classList.toggle('active',panel.dataset.recordPanel===name);
            });
        }

        page.querySelectorAll('[data-record-tab]').forEach(function(btn){
            btn.addEventListener('click',function(){openTab(btn.dataset.recordTab)});
        });

        function renderHeader(run){
            var code=run.run_code||run.payroll_code||('RUN-'+(run.id||''));
            var labelEl=page.querySelector('[data-selected-run-label]');
            var metaEl=page.querySelector('[data-selected-run-meta]');
            var runStatus=page.querySelector('[data-selected-run-status]');
            var payStatus=page.querySelector('[data-selected-payment-status]');

            if(labelEl)labelEl.textContent=code;
            if(metaEl)metaEl.textContent=monthLabel(run.payroll_month)+' · '+String(run.total_employees||0)+' employees';

            if(runStatus){
                runStatus.textContent=label(run.status);
                runStatus.className='pr-chip '+tone(run.status);
            }
            if(payStatus){
                payStatus.textContent=label(run.payment_status||'pending');
                payStatus.className='pr-chip '+tone(run.payment_status||'pending');
            }
        }

        function renderSummary(run,financeExport){
            var summary=page.querySelector('[data-run-summary]');
            var runInfo=page.querySelector('[data-run-record-info]');
            var financeInfo=page.querySelector('[data-finance-info]');
            financeExport=financeExport||{};

            if(summary){
                summary.innerHTML=
                    '<article class="pr-summary-box"><span>Employees</span><strong>'+esc(run.total_employees||0)+'</strong></article>'+
                    '<article class="pr-summary-box"><span>Gross Earnings</span><strong>'+money(run.gross_earnings_total||run.gross_total)+'</strong></article>'+
                    '<article class="pr-summary-box"><span>Deductions</span><strong>'+money(run.deduction_total||run.deductions_total)+'</strong></article>'+
                    '<article class="pr-summary-box"><span>Net Payable</span><strong>'+money(run.net_payable_total)+'</strong></article>';
            }

            if(runInfo){
                runInfo.innerHTML=
                    '<div class="pr-info-row"><span>Payroll month</span><strong>'+esc(monthLabel(run.payroll_month))+'</strong></div>'+
                    '<div class="pr-info-row"><span>Salary date</span><strong>'+esc(dateLabel(run.salary_date))+'</strong></div>'+
                    '<div class="pr-info-row"><span>Employer contributions</span><strong>'+money(run.employer_contribution_total||run.employer_contributions_total)+'</strong></div>'+
                    '<div class="pr-info-row"><span>Created</span><strong>'+esc(dateTimeLabel(run.created_at))+'</strong></div>';
            }

            if(financeInfo){
                var financeStatus=financeExport.finance_status||run.erp_status||'not_sent';
                var financeNo=financeExport.finance_request_no||financeExport.request_no||run.finance_request_no||'';
                if(financeEnabled){
                    financeInfo.innerHTML=
                        '<div class="pr-info-row"><span>Finance integration</span><strong>Enabled</strong></div>'+
                        '<div class="pr-info-row"><span>Finance status</span><strong>'+esc(label(financeStatus))+'</strong></div>'+
                        '<div class="pr-info-row"><span>Finance request</span><strong>'+esc(financeNo||'Not available')+'</strong></div>'+
                        '<div class="pr-info-row"><span>Payment status</span><strong>'+esc(label(run.payment_status||'pending'))+'</strong></div>';
                }else{
                    financeInfo.innerHTML=
                        '<div class="pr-info-row"><span>Workflow</span><strong>Standalone HRMS</strong></div>'+
                        '<div class="pr-info-row"><span>Payment date</span><strong>'+esc(dateLabel(run.payment_date))+'</strong></div>'+
                        '<div class="pr-info-row"><span>Reference</span><strong>'+esc(run.payment_reference||'—')+'</strong></div>'+
                        '<div class="pr-info-row"><span>Payment status</span><strong>'+esc(label(run.payment_status||'pending'))+'</strong></div>';
                }
            }
        }

        function renderItems(items){
            var list=page.querySelector('[data-items-list]');
            var note=page.querySelector('[data-items-note]');
            var count=page.querySelector('[data-employee-count]');
            if(note)note.textContent=(items&&items.length?items.length+' employee records in this run.':'No employee results available.');
            if(count)count.textContent=String(items&&items.length?items.length:0);
            if(!list)return;

            if(!items||!items.length){
                list.innerHTML='<div class="pr-empty">No employee payroll results were found for this run.</div>';
                return;
            }

            list.innerHTML=items.map(function(item){
                var name=item.display_name_snapshot||item.employee_name_snapshot||'Employee';
                var code=item.employee_code||item.employee_code_snapshot||'';
                var working=Number(item.working_days||0).toFixed(2);
                var payable=Number(item.payable_days||0).toFixed(2);
                var search=(name+' '+code).toLowerCase();

                return '<div class="pr-employee-row" data-employee-row data-search="'+esc(search)+'">'+
                    '<div class="pr-person"><span class="pr-avatar">'+esc(initials(name))+'</span><div><strong>'+esc(name)+'</strong><small>'+esc(code)+'</small></div></div>'+
                    '<div class="pr-cell"><strong>'+payable+' / '+working+'</strong><small>Payable / working days</small></div>'+
                    '<div class="pr-cell"><strong>'+money(item.earned_gross||item.gross_earnings)+'</strong><small>Calculated gross</small></div>'+
                    '<div class="pr-cell"><strong>'+money(item.employee_deductions_total||item.employee_deduction_total)+'</strong><small>Employee deductions</small></div>'+
                    '<div class="pr-cell"><strong>'+money(item.net_payable)+'</strong><small>Final payable</small></div>'+
                    '<div class="pr-cell"><span class="pr-chip '+tone(item.payment_status||'pending')+'">'+esc(label(item.payment_status||'pending'))+'</span></div>'+
                '</div>';
            }).join('');
        }

        function initials(name){
            var parts=String(name||'E').trim().split(/\s+/).slice(0,2);
            return parts.map(function(part){return part.charAt(0).toUpperCase()}).join('')||'E';
        }

        function renderPayslips(payslips,run){
            var list=page.querySelector('[data-payslip-list]');
            var note=page.querySelector('[data-payslip-note]');
            var count=page.querySelector('[data-payslip-count]');
            var paid=String((run&&run.payment_status)||'pending').toLowerCase();
            var isPaid=paid==='paid'||paid==='partially_paid';

            if(count)count.textContent=String(payslips&&payslips.length?payslips.length:0);
            if(note){
                note.textContent=isPaid
                    ? (payslips&&payslips.length?payslips.length+' payslips generated for this paid run.':'Payment is confirmed. Payslips can now be generated.')
                    : 'Payslips become available after the payroll payment status is confirmed as Paid.';
            }

            if(!list)return;
            if(!payslips||!payslips.length){
                list.innerHTML='<div class="pr-empty">No payslips have been generated for this payroll run.</div>';
                return;
            }

            list.innerHTML=payslips.map(function(payslip){
                var name=payslip.display_name_snapshot||payslip.employee_name_snapshot||'Employee';
                var status=payslip.status||'generated';
                return '<article class="pr-payslip" data-payslip-id="'+Number(payslip.id||0)+'" tabindex="0" role="button">'+
                    '<div><strong>'+esc(name)+'</strong><small>'+esc(payslip.payslip_number||'')+' · '+esc(monthLabel(payslip.payslip_month))+' · Net '+money(payslip.net_payable||0)+'</small></div>'+
                    '<span class="pr-chip '+tone(status)+'">'+esc(label(status))+'</span>'+
                '</article>';
            }).join('');
        }

        function updatePayslipActions(run,payslips){
            var payment=String((run&&run.payment_status)||'pending').toLowerCase();
            var isPaid=payment==='paid'||payment==='partially_paid';
            var hasPayslips=!!(payslips&&payslips.length);
            var generate=page.querySelector('[data-generate-payslips]');
            var release=page.querySelector('[data-release-payslips]');
            if(generate)generate.disabled=!isPaid;
            if(release)release.disabled=!(isPaid&&hasPayslips);
        }

        function loadRun(runId){
            runId=Number(runId||0);
            if(!runId||!endpoints.details)return Promise.resolve();

            return fetch(endpoints.details+runId,{
                credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest'}
            })
            .then(function(response){return response.json()})
            .then(function(json){
                if(!json||json.success===false)throw new Error((json&&json.message)||'Unable to load payroll run.');
                var data=json.data||{};
                var run=data.run||{};
                var items=data.items||[];
                var payslips=data.payslips||[];
                var financeExport=data.finance_export||{};

                page.setAttribute('data-selected-run-id',runId);
                var routeUrl=new URL(window.location.href);
                routeUrl.searchParams.set('run_id',String(runId));
                history.replaceState(null,'',routeUrl.pathname+routeUrl.search+window.location.hash);
                page.querySelectorAll('[data-run-id]').forEach(function(row){
                    row.classList.toggle('active',Number(row.dataset.runId||0)===runId);
                });

                renderHeader(run);
                renderSummary(run,financeExport);
                renderItems(items);
                renderPayslips(payslips,run);
                updatePayslipActions(run,payslips);
                openTab('summary');

                if(window.lucide)window.lucide.createIcons();
            })
            .catch(function(err){showToast(err.message||'Unable to load payroll run.',true)});
        }

        page.querySelectorAll('[data-run-id]').forEach(function(row){
            row.addEventListener('click',function(){loadRun(row.dataset.runId)});
        });

        var runSearch=page.querySelector('[data-run-search]');
        var runFilter=page.querySelector('[data-run-filter]');

        function applyRunFilters(){
            var q=(runSearch?runSearch.value:'').toLowerCase().trim();
            var status=(runFilter?runFilter.value:'').toLowerCase().trim();
            page.querySelectorAll('[data-runs-table] tbody tr').forEach(function(row){
                var show=true;
                if(q&&String(row.dataset.search||'').indexOf(q)===-1)show=false;
                if(status&&String(row.dataset.status||'').toLowerCase()!==status)show=false;
                row.hidden=!show;
            });
        }

        if(runSearch)runSearch.addEventListener('input',applyRunFilters);
        if(runFilter)runFilter.addEventListener('change',applyRunFilters);

        var employeeSearch=page.querySelector('[data-employee-search]');
        if(employeeSearch){
            employeeSearch.addEventListener('input',function(){
                var q=employeeSearch.value.toLowerCase().trim();
                page.querySelectorAll('[data-employee-row]').forEach(function(row){
                    row.hidden=!!q&&String(row.dataset.search||'').indexOf(q)===-1;
                });
            });
        }

        function postAction(url,runId){
            var fd=new FormData();
            fd.append('run_id',runId);
            return fetch(url,{
                method:'POST',
                body:fd,
                credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest'}
            }).then(function(response){return response.json()});
        }

        var generateBtn=page.querySelector('[data-generate-payslips]');
        if(generateBtn){
            generateBtn.addEventListener('click',function(){
                var id=currentRunId();
                if(!id||!endpoints.generatePayslips||generateBtn.disabled)return;
                generateBtn.disabled=true;
                postAction(endpoints.generatePayslips,id)
                    .then(function(json){
                        if(!json||json.success===false)throw new Error((json&&json.message)||'Unable to generate payslips.');
                        showToast(json.message||'Payslips generated.');
                        return loadRun(id);
                    })
                    .catch(function(err){showToast(err.message||'Unable to generate payslips.',true)});
            });
        }

        var releaseBtn=page.querySelector('[data-release-payslips]');
        if(releaseBtn){
            releaseBtn.addEventListener('click',function(){
                var id=currentRunId();
                if(!id||!endpoints.releasePayslips||releaseBtn.disabled)return;
                releaseBtn.disabled=true;
                postAction(endpoints.releasePayslips,id)
                    .then(function(json){
                        if(!json||json.success===false)throw new Error((json&&json.message)||'Unable to release payslips.');
                        showToast(json.message||'Payslips released.');
                        return loadRun(id);
                    })
                    .catch(function(err){showToast(err.message||'Unable to release payslips.',true)});
            });
        }

        var drawer=page.querySelector('[data-payslip-drawer]');
        var drawerTitle=page.querySelector('[data-payslip-title]');
        var drawerSubtitle=page.querySelector('[data-payslip-subtitle]');
        var drawerBody=page.querySelector('[data-payslip-body]');
        var drawerMeta=page.querySelector('[data-payslip-meta]');
        var drawerNet=page.querySelector('[data-payslip-net]');
        var drawerDownload=page.querySelector('[data-payslip-download]');

        function closePayslip(){
            if(drawer)drawer.hidden=true;
        }

        function openPayslip(id){
            id=Number(id||0);
            if(!id||!drawer||!endpoints.payslipDetails)return;

            drawer.hidden=false;
            if(drawerTitle)drawerTitle.textContent='Payslip';
            if(drawerSubtitle)drawerSubtitle.textContent='Loading employee payroll document…';
            if(drawerBody)drawerBody.innerHTML='<div class="pr-empty">Loading payslip…</div>';
            if(drawerDownload){drawerDownload.hidden=true;drawerDownload.removeAttribute('href');}
            if(drawerMeta)drawerMeta.textContent='';
            if(drawerNet)drawerNet.textContent='';

            fetch(endpoints.payslipDetails+id,{
                credentials:'same-origin',
                headers:{'X-Requested-With':'XMLHttpRequest'}
            })
            .then(function(response){return response.json()})
            .then(function(json){
                if(!json||json.success===false)throw new Error((json&&json.message)||'Unable to load payslip.');
                var data=json.data||{};
                var payslip=data.payslip||{};
                var item=data.item||{};
                var run=data.run||{};
                var name=item.display_name_snapshot||payslip.display_name_snapshot||'Employee';

                if(drawerTitle)drawerTitle.textContent=name;
                if(drawerSubtitle)drawerSubtitle.textContent=(payslip.payslip_number||'Payslip')+' · '+label(payslip.status||'generated');
                if(drawerBody)drawerBody.innerHTML=data.html_snapshot||'<div class="pr-empty">No stored payslip snapshot is available.</div>';
                if(drawerMeta)drawerMeta.textContent=monthLabel(payslip.payslip_month||run.payroll_month)+(payslip.generated_at?' · Generated '+dateLabel(payslip.generated_at):'');
                if(drawerNet)drawerNet.textContent='Net Payable: '+money(item.net_payable||payslip.net_payable||0);
                if(drawerDownload&&endpoints.payslipDownload){drawerDownload.href=endpoints.payslipDownload+id;drawerDownload.target='_blank';drawerDownload.rel='noopener';drawerDownload.hidden=false;}
            })
            .catch(function(err){
                if(drawerBody)drawerBody.innerHTML='<div class="pr-empty">'+esc(err.message||'Unable to load payslip.')+'</div>';
                showToast(err.message||'Unable to load payslip.',true);
            });
        }

        page.addEventListener('click',function(event){
            if(event.target.closest('[data-payslip-close]')){
                closePayslip();
                return;
            }
            var payslip=event.target.closest('[data-payslip-id]');
            if(payslip&&page.contains(payslip)){
                openPayslip(payslip.getAttribute('data-payslip-id'));
            }
        });

        page.addEventListener('keydown',function(event){
            if(event.key==='Escape'){
                closePayslip();
                return;
            }
            var payslip=event.target.closest('[data-payslip-id]');
            if(payslip&&(event.key==='Enter'||event.key===' ')){
                event.preventDefault();
                openPayslip(payslip.getAttribute('data-payslip-id'));
            }
        });

        var refreshBtn=page.querySelector('[data-refresh-records]');
        if(refreshBtn){
            refreshBtn.addEventListener('click',function(){
                if(window.HRMS_ADMIN&&typeof window.HRMS_ADMIN.renderCurrentRoute==='function'){
                    window.HRMS_ADMIN.renderCurrentRoute();
                }else{
                    window.location.reload();
                }
            });
        }

        if(window.lucide)window.lucide.createIcons();
    })();
    </script>
</section>
