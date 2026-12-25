<?php
/**
 * HRMS Payroll Review — lock, send to Finance, track payment status.
 */

if (!function_exists('esc')) {
    function esc($value) {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('pr_money')) {
    function pr_money($value) {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('pr_label')) {
    function pr_label($value) {
        $value = trim((string) $value);
        return $value === '' ? 'Not set' : ucwords(str_replace('_', ' ', $value));
    }
}

if (!function_exists('pr_site_url')) {
    function pr_site_url($path) {
        return function_exists('site_url') ? site_url($path) : '/index.php/' . ltrim((string) $path, '/');
    }
}

$activeRun = is_array($active_run ?? null) ? $active_run : [];
$runStats = is_array($run_stats ?? null) ? $run_stats : [];
$financeExport = is_array($finance_export ?? null) ? $finance_export : [];
$ui = isset($ui_workflow) && is_array($ui_workflow) ? $ui_workflow : [];
$financeEnabled = !empty($finance_enabled) || !empty($ui['finance_enabled']);
$endpoints = is_array($payroll_endpoints ?? null) ? $payroll_endpoints : [];
$workflowSteps = isset($ui['workflow_steps']) && is_array($ui['workflow_steps']) ? $ui['workflow_steps'] : [];

$runId = (int) ($activeRun['id'] ?? 0);
$runNo = (string) ($activeRun['payroll_code'] ?? $activeRun['run_code'] ?? ('RUN-' . $runId));
$runStatus = (string) ($activeRun['status'] ?? 'not_started');
$approvalStatus = (string) ($activeRun['approval_status'] ?? 'not_required');
$erpStatus = (string) ($activeRun['erp_status'] ?? 'not_sent');
$paymentStatus = (string) ($activeRun['payment_status'] ?? 'pending');
$payrollMonth = (string) ($activeRun['payroll_month'] ?? '');
$monthLabel = $payrollMonth !== '' ? date('M Y', strtotime($payrollMonth)) : 'Not set';

$employeeCount = (int) ($activeRun['total_employees'] ?? ($runStats['total_items'] ?? 0));
$grossTotal = (float) ($activeRun['gross_total'] ?? ($runStats['gross_total'] ?? 0));
$netTotal = (float) ($activeRun['net_payable_total'] ?? ($runStats['hrms_net_total'] ?? 0));

$financeStatus = (string) ($financeExport['finance_status'] ?? 'not_sent');
$financeRequestNo = (string) ($ui['finance_request_no'] ?? $financeExport['finance_request_no'] ?? $financeExport['request_no'] ?? '');
$callbackRef = (string) ($ui['callback_reference'] ?? $financeExport['callback_reference'] ?? '');
$financeResponseJson = (string) ($financeExport['response_json'] ?? '');

$uiFinanceStatusLabel = (string) ($ui['ui_finance_status_label'] ?? pr_label($financeStatus !== 'not_sent' ? $financeStatus : $erpStatus));
$uiStatusLabel = (string) ($ui['ui_status_label'] ?? pr_label($runStatus));
$uiPaymentStatusLabel = (string) ($ui['ui_payment_status_label'] ?? pr_label($paymentStatus));

$canLock = !empty($ui['can_lock']);
$canSendFinance = !empty($ui['can_send_finance']);
$canRefreshFinance = !empty($ui['can_refresh_finance']);
$hasFinanceResponse = !empty($ui['has_finance_response']);
$showFinanceRefs = !empty($ui['show_finance_request_no']);
$isPaid = !empty($ui['is_paid']);
$uiPrimaryAction = isset($ui['ui_primary_action']) && is_array($ui['ui_primary_action']) ? $ui['ui_primary_action'] : null;
$primaryActionKey = (string) ($uiPrimaryAction['action_key'] ?? '');

$payrollNav = [
    ['label' => 'Overview', 'slug' => 'payroll-overview', 'icon' => 'layout-dashboard'],
    ['label' => 'Salary Structure', 'slug' => 'salary-structure', 'icon' => 'wallet-cards'],
    ['label' => 'Process Payroll', 'slug' => 'process-payroll', 'icon' => 'calculator'],
    ['label' => 'Review', 'slug' => 'payroll-review', 'icon' => 'badge-check'],
    ['label' => 'Records', 'slug' => 'payroll-records', 'icon' => 'history'],
];
$activePayrollSlug = 'payroll-review';

$urls = [
    'lock' => rtrim((string) ($endpoints['lockBase'] ?? pr_site_url('hrms/admin/payroll/review/lock')), '/') . '/' . $runId,
    'sendFinance' => rtrim((string) ($endpoints['sendToFinanceBase'] ?? pr_site_url('hrms/admin/payroll/review/send-finance')), '/') . '/' . $runId,
    'financeStatus' => rtrim((string) ($endpoints['financeStatusBase'] ?? pr_site_url('hrms/admin/payroll/review/finance-status')), '/') . '/' . $runId,
];
?>

<section class="ppd" data-payroll-review data-run-id="<?= $runId; ?>">
    <style>
        .ppd, .ppd * { box-sizing: border-box; }
        .ppd { display: grid; gap: 16px; color: var(--ems-text); font-family: "Outfit", ui-sans-serif, system-ui, sans-serif; overflow-x: hidden; }
        .payroll-nav { display: flex; gap: 8px; padding: 6px; border: 1px solid var(--ems-border-card); border-radius: 8px; background: var(--ems-surface-soft); overflow-x: auto; }
        .payroll-nav a { min-height: 38px; padding: 0 13px; display: inline-flex; align-items: center; gap: 8px; border-radius: 6px; color: var(--ems-muted); font-size: 13px; font-weight: 600; text-decoration: none; white-space: nowrap; }
        .payroll-nav a.active { background: var(--ems-surface); color: var(--ems-primary); box-shadow: var(--ems-shadow-card); }
        .ppd-head { display: flex; justify-content: space-between; gap: 16px; flex-wrap: wrap; align-items: flex-start; }
        .ppd-title h1 { margin: 0; font-size: 24px; font-weight: 600; color: var(--ems-text-deep); }
        .ppd-title p { margin: 6px 0 0; color: var(--ems-muted); font-size: 13px; }
        .ppd-card { border: 1px solid var(--ems-border-card); border-radius: 8px; background: var(--ems-surface); padding: 16px; box-shadow: var(--ems-shadow-card); }
        .ppd-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .ppd-kv { display: grid; gap: 4px; }
        .ppd-kv span { color: var(--ems-muted); font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; }
        .ppd-kv strong { color: var(--ems-text-deep); font-size: 14px; font-weight: 600; }
        .ppd-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
        .ppd-btn { min-height: 36px; border: 1px solid var(--ems-border-control); border-radius: 6px; background: var(--ems-surface); color: var(--ems-text-deep); padding: 0 12px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; text-decoration: none; }
        .ppd-btn:disabled { opacity: .45; cursor: not-allowed; }
        .ppd-btn.primary { background: var(--ems-primary-gradient); color: var(--ems-surface); border-color: transparent; }
        .ppd-note { margin: 0; color: var(--ems-muted); font-size: 12px; line-height: 1.5; }
        .ppd-alert { padding: 10px 12px; border-radius: 6px; border: 1px solid var(--ems-border-card); background: var(--ems-surface-soft); font-size: 12px; color: var(--ems-muted); }
        .ppd-code { margin: 0; padding: 12px; border-radius: 6px; background: var(--ems-surface-soft); border: 1px solid var(--ems-border-light); font-size: 11px; max-height: 220px; overflow: auto; white-space: pre-wrap; word-break: break-word; }
        .ppd-toast { position: fixed; right: 20px; bottom: 20px; z-index: 20000; display: none; padding: 12px 14px; border-radius: 6px; background: var(--ems-surface); border: 1px solid var(--ems-border-card); box-shadow: var(--ems-shadow-card-hover); font-size: 13px; font-weight: 600; }
        .ppd-toast.show { display: block; }
        .ppd-toast.error { color: var(--ems-red); }
        .ppd-flow { display: flex; flex-wrap: wrap; gap: 8px; }
        .ppd-flow-chip { min-height: 32px; padding: 0 10px; border-radius: 999px; display: inline-flex; align-items: center; gap: 6px; font-size: 11px; font-weight: 600; border: 1px solid var(--ems-border-card); color: var(--ems-muted); background: var(--ems-surface-soft); }
        .ppd-flow-chip.done { color: var(--ems-primary); border-color: color-mix(in srgb, var(--ems-primary) 25%, var(--ems-border-card)); background: var(--ems-primary-soft); }
        .ppd-flow-chip.active { color: var(--ems-surface); border-color: transparent; background: var(--ems-primary-gradient); }
        @media (max-width: 768px) { .ppd-grid-2 { grid-template-columns: 1fr; } }
    </style>

    <nav class="payroll-nav" aria-label="Payroll navigation">
        <?php foreach ($payrollNav as $navItem): ?>
            <a href="#<?= esc($navItem['slug']); ?>" class="<?= $activePayrollSlug === $navItem['slug'] ? 'active' : ''; ?>">
                <i data-lucide="<?= esc($navItem['icon']); ?>"></i>
                <?= esc($navItem['label']); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <header class="ppd-head">
        <div class="ppd-title">
            <h1>Payroll Review</h1>
            <p>Final payroll handoff: review calculated payroll, lock it, send to Finance, and track payment status.</p>
        </div>
        <div class="ppd-actions">
            <button type="button" class="ppd-btn" data-pr-action="refresh-page"><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
    </header>

    <?php if (!$financeEnabled): ?>
        <div class="ppd-alert">Finance integration is disabled. Enable <code>HrmsFinance.enabled</code> to use Send to Finance, or use Demo Payment on Process Payroll.</div>
    <?php endif; ?>

    <?php if ($runId <= 0): ?>
        <div class="ppd-card">
            <p class="ppd-note">No payroll run selected. Generate payroll from <a href="#process-payroll">Process Payroll</a> first.</p>
            <div class="ppd-actions" style="margin-top:12px;">
                <a class="ppd-btn primary" href="#process-payroll"><i data-lucide="calculator"></i> Go to Process Payroll</a>
            </div>
        </div>
    <?php else: ?>
        <?php if (!empty($workflowSteps)): ?>
        <div class="ppd-card">
            <p class="ppd-note" style="margin-bottom:10px;">Workflow progress</p>
            <div class="ppd-flow" aria-label="Payroll workflow progress">
                <?php foreach ($workflowSteps as $step): ?>
                    <span class="ppd-flow-chip <?= esc($step['state'] ?? 'pending'); ?>"><?= esc($step['label'] ?? ''); ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="ppd-card">
            <div class="ppd-grid-2">
                <div class="ppd-kv"><span>Payroll Run No</span><strong><?= esc($runNo); ?></strong></div>
                <div class="ppd-kv"><span>Payroll Month</span><strong><?= esc($monthLabel); ?></strong></div>
                <div class="ppd-kv"><span>Employee Count</span><strong><?= number_format($employeeCount); ?></strong></div>
                <div class="ppd-kv"><span>Gross Salary Total</span><strong><?= pr_money($grossTotal); ?></strong></div>
                <div class="ppd-kv"><span>Net Payable Total</span><strong><?= pr_money($netTotal); ?></strong></div>
                <div class="ppd-kv"><span>Lock / Run Status</span><strong><?= esc($uiStatusLabel); ?></strong></div>
                <div class="ppd-kv"><span>Finance Status</span><strong data-pr-finance-status><?= esc($uiFinanceStatusLabel); ?></strong></div>
                <div class="ppd-kv"><span>Payment Status</span><strong data-pr-payment-status><?= esc($uiPaymentStatusLabel); ?></strong></div>
                <?php if ($showFinanceRefs): ?>
                <div class="ppd-kv"><span>Finance Request No</span><strong><?= esc($financeRequestNo !== '' ? $financeRequestNo : '—'); ?></strong></div>
                <div class="ppd-kv"><span>Callback Reference</span><strong><?= esc($callbackRef !== '' ? $callbackRef : '—'); ?></strong></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="ppd-card">
            <p class="ppd-note" style="margin-bottom:12px;">
                <?php if ($isPaid): ?>
                    Finance confirmed payment. Generate and release payslips from Payroll Records.
                <?php elseif ($canSendFinance): ?>
                    Payroll is locked. Send the payment request to Finance when ready.
                <?php elseif ($canLock): ?>
                    Payroll review is complete. Lock this run before sending to Finance.
                <?php elseif ($canRefreshFinance): ?>
                    Payment status is managed by Finance. Refresh to sync the latest status.
                <?php else: ?>
                    Finance owns payment truth. HRMS will not mark payroll paid until Finance reports paid.
                <?php endif; ?>
            </p>
            <div class="ppd-actions">
                <?php if ($uiPrimaryAction && ($uiPrimaryAction['action_key'] ?? '') === 'lock'): ?>
                    <button type="button" class="ppd-btn primary" data-pr-action="lock"><i data-lucide="lock"></i> Lock Payroll</button>
                <?php elseif ($uiPrimaryAction && ($uiPrimaryAction['action_key'] ?? '') === 'sendFinance'): ?>
                    <button type="button" class="ppd-btn primary" data-pr-action="sendFinance"><i data-lucide="send"></i> Send to Finance</button>
                <?php elseif ($uiPrimaryAction && ($uiPrimaryAction['action_key'] ?? '') === 'financeStatus'): ?>
                    <button type="button" class="ppd-btn primary" data-pr-action="financeStatus"><i data-lucide="cloud-sync"></i> Refresh Finance Status</button>
                <?php elseif ($uiPrimaryAction && ($uiPrimaryAction['action_key'] ?? '') === 'navigate' && !empty($uiPrimaryAction['target'])): ?>
                    <a class="ppd-btn primary" href="#<?= esc($uiPrimaryAction['target']); ?>"><i data-lucide="<?= esc($uiPrimaryAction['icon'] ?? 'arrow-right'); ?>"></i> <?= esc($uiPrimaryAction['label'] ?? 'Continue'); ?></a>
                <?php endif; ?>

                <?php if ($primaryActionKey !== 'lock'): ?>
                    <button type="button" class="ppd-btn" data-pr-action="lock" <?= $canLock ? '' : 'disabled'; ?>><i data-lucide="lock"></i> Lock Payroll</button>
                <?php endif; ?>
                <?php if ($primaryActionKey !== 'sendFinance'): ?>
                    <button type="button" class="ppd-btn" data-pr-action="sendFinance" <?= $canSendFinance ? '' : 'disabled'; ?> title="<?= $canSendFinance ? '' : 'Lock payroll before sending to Finance'; ?>"><i data-lucide="send"></i> Send to Finance</button>
                <?php endif; ?>
                <?php if ($primaryActionKey !== 'financeStatus'): ?>
                    <button type="button" class="ppd-btn" data-pr-action="financeStatus" <?= $canRefreshFinance ? '' : 'disabled'; ?>><i data-lucide="cloud-sync"></i> Refresh Finance Status</button>
                <?php endif; ?>

                <?php if ($hasFinanceResponse): ?>
                    <button type="button" class="ppd-btn" data-pr-action="toggleResponse"><i data-lucide="file-json"></i> View Finance Response</button>
                <?php endif; ?>
                <a class="ppd-btn" href="#process-payroll"><i data-lucide="calculator"></i> Back to Process Payroll</a>
                <a class="ppd-btn" href="#payroll-records"><i data-lucide="history"></i> Open Payroll Records</a>
            </div>
            <?php if ($hasFinanceResponse): ?>
                <pre class="ppd-code" data-pr-response hidden style="margin-top:12px;"><?= esc($financeResponseJson); ?></pre>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="ppd-toast" data-pr-toast></div>

    <script type="application/json" data-pr-urls><?= json_encode($urls, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?></script>
    <script>
        (function () {
            var root = document.querySelector('[data-payroll-review]');
            if (!root || root.dataset.ready === '1') return;
            root.dataset.ready = '1';

            var urls = {};
            try { urls = JSON.parse((root.querySelector('[data-pr-urls]') || {}).textContent || '{}'); } catch (e) { urls = {}; }
            var toast = root.querySelector('[data-pr-toast]');
            var responseBox = root.querySelector('[data-pr-response]');

            function showToast(message, isError) {
                if (!toast) return;
                toast.textContent = message;
                toast.className = 'ppd-toast show' + (isError ? ' error' : '');
                setTimeout(function () { toast.className = 'ppd-toast'; }, 3500);
            }

            function reloadPage() {
                if (window.HRMSAdmin && typeof window.HRMSAdmin.loadPage === 'function') {
                    window.HRMSAdmin.loadPage('payroll-review');
                    return;
                }
                window.location.reload();
            }

            function post(url) {
                var body = new URLSearchParams();
                body.append('run_id', root.dataset.runId || '0');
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

            function get(url) {
                return fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'run_id=' + encodeURIComponent(root.dataset.runId || '0'), {
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).then(function (response) {
                    return response.json().then(function (json) {
                        if (!response.ok || !json || json.success === false) {
                            throw new Error((json && json.message) || 'Request failed.');
                        }
                        return json;
                    });
                });
            }

            root.addEventListener('click', function (event) {
                var button = event.target.closest('[data-pr-action]');
                if (!button || button.disabled) return;
                var action = button.getAttribute('data-pr-action');

                if (action === 'refresh-page') {
                    reloadPage();
                    return;
                }
                if (action === 'toggleResponse' && responseBox) {
                    responseBox.hidden = !responseBox.hidden;
                    return;
                }

                var url = '';
                var runner = null;
                if (action === 'lock') { url = urls.lock; runner = post; }
                if (action === 'sendFinance') { url = urls.sendFinance; runner = post; }
                if (action === 'financeStatus') { url = urls.financeStatus; runner = get; }
                if (!url || !runner) return;

                button.disabled = true;
                runner(url).then(function (json) {
                    showToast(json.message || 'Done.');
                    setTimeout(reloadPage, 700);
                }).catch(function (error) {
                    showToast(error.message || 'Request failed.', true);
                }).finally(function () {
                    button.disabled = false;
                });
            });

            if (window.lucide) window.lucide.createIcons();
        })();
    </script>
</section>
