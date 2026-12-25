<?php
use App\Models\Procurement\ProcurementInvoiceModel;

$invoiceModel = new ProcurementInvoiceModel();
$procUser = isset($procurement_user) && is_array($procurement_user) ? $procurement_user : array();
$brandId = isset($brand_id) ? (int) $brand_id : (isset($procUser['brand_id']) ? (int) $procUser['brand_id'] : 0);
$moduleReady = $invoiceModel->moduleReady();
if ($moduleReady && $brandId > 0) {
    try {
        \App\Services\procurement\ProcurementVendorContactService::syncEmptyVendorEmails();
    } catch (\Throwable $e) {
    }
    try {
        $invoiceModel->syncFinancePaymentStatusesFromErp($procUser, $brandId);
    } catch (\Throwable $e) {
    }
    try {
        \App\Services\finance\ProcurementFinancePaymentSyncNative::repairAwaitingBankInvoices(
            $brandId,
            (int) ($procUser['user_id'] ?? ($procUser['id'] ?? 0))
        );
    } catch (\Throwable $e) {
    }
    try {
        \App\Services\procurement\ProcurementPaymentAdviceService::repairPaidInvoices($brandId, (int) ($procUser['user_id'] ?? 0), false);
    } catch (\Throwable $e) {
    }
}
$orders = $moduleReady ? $invoiceModel->purchaseOrdersReadyForInvoice($brandId) : array();
$invoices = $moduleReady ? $invoiceModel->vendorInvoices($brandId) : array();
$hasInventory = !empty($has_inventory);
$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}

$invoiceCountByPo = array();
foreach ($invoices as $invRow) {
    $pid = (int) ($invRow['po_id'] ?? 0);
    if ($pid > 0) {
        $invoiceCountByPo[$pid] = isset($invoiceCountByPo[$pid]) ? ($invoiceCountByPo[$pid] + 1) : 1;
    }
}

$kpiPendingFinance = 0;
$kpiPaid = 0;
$kpiAwaitingVerify = 0;
foreach ($invoices as $invRow) {
    $pay = strtolower(trim((string) ($invRow['finance_payment_status'] ?? '')));
    $verify = strtolower(trim((string) ($invRow['verification_status'] ?? '')));
    if ($pay === 'paid') {
        $kpiPaid++;
    } elseif (in_array($pay, array('pending_finance', 'approved_awaiting_bank', 'sent_to_bank'), true)) {
        $kpiPendingFinance++;
    }
    if ($verify !== 'verified' && $pay !== 'paid') {
        $kpiAwaitingVerify++;
    }
}

if (!function_exists('proc_invoice_money')) {
    function proc_invoice_money($value)
    {
        return '₹' . number_format((float) $value, 2);
    }
}

if (!function_exists('proc_invoice_chip')) {
    function proc_invoice_chip($value, $label = null)
    {
        $value = strtolower(trim((string) $value));
        if ($value === '') {
            $value = 'pending';
        }
        $tone = 'neutral';
        if (in_array($value, array('verified', 'paid', 'sent', 'clear', 'approved', 'approved_awaiting_bank', 'sent_to_bank', 'generated', 'ready_to_send', 'resent', 'sent_to_finance'), true)) {
            $tone = 'green';
        } elseif (in_array($value, array('bank_statement_full_sensitive', 'full_bank_statement', 'sensitive_bank_statement', 'blocked_sensitive_document'), true)) {
            $tone = 'red';
        } elseif (in_array($value, array('pending', 'pending_review', 'not_sent', 'partially_readable', 'pending_finance'), true)) {
            $tone = 'amber';
        } elseif (in_array($value, array('unreadable', 'missing_pages', 'rejected', 'failed', 'correction_required', 'payment_failed'), true)) {
            $tone = 'red';
        }
        $text = $label !== null && $label !== ''
            ? (string) $label
            : ucwords(str_replace('_', ' ', $value));
        return '<span class="vi-chip ' . esc($tone) . '">' . esc($text) . '</span>';
    }
}

if (!function_exists('proc_invoice_handoff_state')) {
    function proc_invoice_handoff_state(array $invoice)
    {
        $financeSend = strtolower(trim((string) ($invoice['finance_send_status'] ?? 'pending')));
        $payment = strtolower(trim((string) ($invoice['finance_payment_status'] ?? 'not_sent')));
        $inventorySend = strtolower(trim((string) ($invoice['inventory_send_status'] ?? '')));
        $financeSent = in_array($financeSend, array('sent', 'sent_to_finance'), true)
            || in_array($payment, array('pending_finance', 'approved_awaiting_bank', 'sent_to_bank', 'paid'), true)
            || (int) ($invoice['finance_integration_id'] ?? 0) > 0;
        $inventorySent = in_array($inventorySend, array('sent', 'sent_to_inventory'), true)
            || ($inventorySend === '' && $financeSent)
            || (int) ($invoice['inventory_integration_id'] ?? 0) > 0;
        return array(
            'finance_sent' => $financeSent,
            'inventory_sent' => $inventorySent,
        );
    }
}

if (!function_exists('proc_po_invoice_handoff_summary')) {
    function proc_po_invoice_handoff_summary($poId, array $invoices)
    {
        $poId = (int) $poId;
        $financeSent = false;
        $inventorySent = false;
        $hasInvoice = false;
        foreach ($invoices as $invoice) {
            if ((int) ($invoice['po_id'] ?? 0) !== $poId) {
                continue;
            }
            $hasInvoice = true;
            $handoff = proc_invoice_handoff_state($invoice);
            if (!empty($handoff['finance_sent'])) {
                $financeSent = true;
            }
            if (!empty($handoff['inventory_sent'])) {
                $inventorySent = true;
            }
        }
        return array(
            'has_invoice' => $hasInvoice,
            'finance_sent' => $financeSent,
            'inventory_sent' => $inventorySent,
        );
    }
}

if (!function_exists('proc_invoice_action_state')) {
    function proc_invoice_action_state(array $invoice)
    {
        $quality = strtolower(trim((string) ($invoice['document_quality'] ?? 'clear')));
        $verification = strtolower(trim((string) ($invoice['verification_status'] ?? 'pending_review')));
        $financeSend = strtolower(trim((string) ($invoice['finance_send_status'] ?? 'pending')));
        $payment = strtolower(trim((string) ($invoice['finance_payment_status'] ?? 'not_sent')));
        $badDocument = in_array($quality, array('unreadable', 'missing_pages'), true);
        $alreadySent = in_array($financeSend, array('sent', 'sent_to_finance'), true) || in_array($payment, array('pending_finance', 'approved_awaiting_bank', 'sent_to_bank', 'paid'), true);
        return array(
            'can_verify' => !$badDocument && $verification !== 'verified' && $payment !== 'paid',
            'can_send' => !$badDocument && $verification === 'verified' && !$alreadySent && $payment !== 'paid',
            'can_correct' => $payment !== 'paid' && !in_array($payment, array('approved_awaiting_bank', 'sent_to_bank'), true),
            'bad_document' => $badDocument,
            'already_sent' => $alreadySent,
        );
    }
}

if (!function_exists('proc_invoice_payment_mail_state')) {
    function proc_invoice_payment_mail_state(array $invoice)
    {
        $preview = \App\Services\procurement\ProcurementPaymentAdviceService::validateSend($invoice, 'manual');
        $mailStatus = strtolower(trim((string) ($invoice['vendor_payment_mail_status'] ?? 'not_sent')));
        $isPaid = strtolower(trim((string) ($invoice['finance_payment_status'] ?? ''))) === 'paid';
        $adviceStatus = strtolower(trim((string) ($invoice['payment_advice_status'] ?? 'not_generated')));
        $email = \App\Services\procurement\ProcurementVendorContactService::resolveEmail($invoice);
        $canResend = $isPaid && $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
            && in_array($mailStatus, array('sent', 'resent', 'failed'), true)
            && !\App\Services\procurement\ProcurementPaymentAdviceService::isSensitiveBankDocument($invoice);
        $showPaymentComm = $isPaid || !in_array($adviceStatus, array('', 'not_generated'), true);
        return array(
            'can_preview' => $isPaid,
            'can_send' => !empty($preview['can_send']),
            'can_resend' => $canResend,
            'show_payment_comm' => $showPaymentComm,
            'reasons' => $preview['reasons'],
            'mail_status' => $mailStatus !== '' ? $mailStatus : 'not_sent',
            'advice_status' => $adviceStatus !== '' ? $adviceStatus : 'not_generated',
            'auto_send' => !empty($invoice['auto_send_payment_advice']),
        );
    }
}
?>

<style>
    .vi-workspace,
    .vi-workspace * {
        box-sizing: border-box;
    }

    .vi-workspace {
        --vi-card: var(--card, #fff);
        --vi-bg: var(--bg, #f6f8fb);
        --vi-text: var(--text, #0f172a);
        --vi-muted: var(--muted, #64748b);
        --vi-line: var(--line, #e2e8f0);
        --vi-brand: var(--brand, #25346f);
        --vi-brand2: var(--brand2, #0ea5e9);
        --vi-green: var(--success, #16a34a);
        --vi-red: var(--danger, #dc2626);
        --vi-amber: var(--warning, #d97706);
        --vi-shadow: var(--shadow, 0 1px 2px rgba(15, 23, 42, .04));
        --vi-soft: color-mix(in srgb, var(--vi-card) 92%, var(--vi-bg));
        --vi-softer: color-mix(in srgb, var(--vi-card) 84%, var(--vi-bg));

        width: 100%;
        max-width: 1440px;
        margin: 0 auto;
        display: grid;
        gap: 14px;
        padding: 0;
        overflow: hidden;
        overflow-x: hidden;
        color: var(--vi-text);
        min-width: 0;
    }

    .vi-hero {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 16px 18px;
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        background: var(--vi-card);
        box-shadow: var(--vi-shadow);
    }

    .vi-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: .12em;
        font-weight: 650;
        color: var(--vi-brand);
    }

    .vi-hero h2 {
        margin: 4px 0 5px;
        font-size: 22px;
        line-height: 1.18;
        font-weight: 620;
        letter-spacing: -.02em;
        color: var(--vi-text);
    }

    .vi-hero p {
        margin: 0;
        color: var(--vi-muted);
        max-width: 720px;
        line-height: 1.48;
        font-size: 13px;
    }

    .vi-hero-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        justify-content: flex-end;
        flex: 0 0 auto;
    }

    .vi-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        min-width: 0;
    }

    .vi-kpi {
        min-width: 0;
        padding: 13px 14px;
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        background: var(--vi-card);
        box-shadow: var(--vi-shadow);
    }

    .vi-kpi span {
        display: block;
        color: var(--vi-muted);
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .vi-kpi strong {
        display: block;
        margin-top: 7px;
        font-size: 22px;
        line-height: 1.05;
        color: var(--vi-text);
        font-weight: 650;
        letter-spacing: -.02em;
    }

    .vi-notice {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px 14px;
        border: 1px solid color-mix(in srgb, var(--vi-brand2) 28%, var(--vi-line));
        border-radius: 8px;
        background: color-mix(in srgb, var(--vi-brand2) 8%, var(--vi-card));
        color: var(--vi-muted);
        font-size: 12px;
        line-height: 1.5;
    }

    .vi-notice strong {
        display: block;
        color: var(--vi-text);
        font-size: 12px;
        font-weight: 650;
        margin-bottom: 2px;
    }

    .vi-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 14px;
        align-items: stretch;
        min-width: 0;
    }

    .vi-panel {
        min-width: 0;
        min-height: 520px;
        max-height: calc(100vh - 220px);
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        background: var(--vi-card);
        overflow: hidden;
        box-shadow: var(--vi-shadow);
        display: flex;
        flex-direction: column;
    }

    .vi-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 13px 15px;
        border-bottom: 1px solid var(--vi-line);
        background: var(--vi-soft);
    }

    .vi-panel-title {
        font-size: 15px;
        font-weight: 620;
        color: var(--vi-text);
        line-height: 1.25;
    }

    .vi-panel-sub {
        font-size: 12px;
        color: var(--vi-muted);
        margin-top: 3px;
        line-height: 1.35;
    }

    .vi-list {
        display: grid;
        gap: 9px;
        padding: 12px;
        overflow-x: hidden;
        overflow-y: auto;
        min-width: 0;
        flex: 1 1 auto;
        min-height: 220px;
        max-height: 380px;
        scrollbar-gutter: stable;
    }

    .vi-list.is-tall {
        max-height: 420px;
    }

    .vi-list-fill {
        flex: 1 1 auto;
        max-height: none;
        min-height: 280px;
    }

    .vi-po-card {
        display: block;
        padding: 12px;
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        background: var(--vi-card);
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        cursor: pointer;
    }

    .vi-po-card:hover {
        border-color: color-mix(in srgb, var(--vi-brand) 24%, var(--vi-line));
        box-shadow: 0 6px 16px color-mix(in srgb, var(--vi-text) 8%, transparent);
    }

    .vi-po-card.is-selected {
        border-color: color-mix(in srgb, var(--vi-brand) 45%, var(--vi-line));
        background: color-mix(in srgb, var(--vi-brand2) 8%, var(--vi-card));
        box-shadow: 0 0 0 1px color-mix(in srgb, var(--vi-brand) 28%, transparent);
    }

    .vi-po-card strong {
        display: block;
        color: var(--vi-text);
        font-weight: 620;
        font-size: 13px;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .vi-po-card p {
        margin: 4px 0 0;
        color: var(--vi-muted);
        font-size: 12px;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .vi-po-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 14px;
        margin-top: 8px;
        font-size: 11px;
        color: var(--vi-muted);
    }

    .vi-po-meta b {
        color: var(--vi-text);
        font-weight: 620;
    }

    .vi-po-card .vi-status-group {
        margin-top: 10px;
    }

    .vi-selected-banner {
        display: none;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 12px;
        padding: 10px 12px;
        border: 1px solid color-mix(in srgb, var(--vi-brand2) 30%, var(--vi-line));
        border-radius: 8px;
        background: color-mix(in srgb, var(--vi-brand2) 8%, var(--vi-card));
        font-size: 12px;
        color: var(--vi-muted);
    }

    .vi-selected-banner.is-visible {
        display: flex;
    }

    .vi-selected-banner strong {
        color: var(--vi-text);
        font-weight: 650;
    }

    .vi-register-card {
        display: none;
        flex-direction: column;
        gap: 10px;
        padding: 13px;
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        background: var(--vi-card);
        min-width: 0;
        transition: border-color .15s ease;
    }

    .vi-register-card.is-visible {
        display: flex;
    }

    .vi-register-card:hover {
        border-color: color-mix(in srgb, var(--vi-brand) 20%, var(--vi-line));
    }

    .vi-register-card.is-paid {
        background: color-mix(in srgb, var(--vi-green) 5%, var(--vi-card));
        border-color: color-mix(in srgb, var(--vi-green) 22%, var(--vi-line));
    }

    .vi-register-main {
        min-width: 0;
    }

    .vi-register-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        min-width: 0;
    }

    .vi-register-top strong {
        display: block;
        color: var(--vi-text);
        font-weight: 620;
        font-size: 14px;
        line-height: 1.35;
    }

    .vi-register-top small {
        display: block;
        margin-top: 3px;
        color: var(--vi-muted);
        font-size: 11px;
        line-height: 1.35;
    }

    .vi-register-amount {
        color: var(--vi-text);
        font-size: 15px;
        font-weight: 650;
        line-height: 1.2;
        white-space: nowrap;
        flex: 0 0 auto;
    }

    .vi-status-group {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-top: 10px;
        align-items: center;
    }

    .vi-chip {
        display: inline-flex;
        align-items: center;
        min-height: 24px;
        padding: 3px 8px;
        border-radius: 5px;
        border: 1px solid var(--vi-line);
        font-size: 10.5px;
        font-weight: 650;
        color: var(--vi-text);
        background: var(--vi-card);
        line-height: 1.15;
        white-space: nowrap;
    }

    .vi-chip.green {
        color: var(--vi-green);
        background: color-mix(in srgb, var(--vi-green) 10%, var(--vi-card));
        border-color: color-mix(in srgb, var(--vi-green) 28%, var(--vi-line));
    }

    .vi-chip.amber {
        color: var(--vi-amber);
        background: color-mix(in srgb, var(--vi-amber) 10%, var(--vi-card));
        border-color: color-mix(in srgb, var(--vi-amber) 28%, var(--vi-line));
    }

    .vi-chip.red {
        color: var(--vi-red);
        background: color-mix(in srgb, var(--vi-red) 9%, var(--vi-card));
        border-color: color-mix(in srgb, var(--vi-red) 26%, var(--vi-line));
    }

    .vi-chip.blue {
        color: var(--vi-brand2);
        background: color-mix(in srgb, var(--vi-brand2) 10%, var(--vi-card));
        border-color: color-mix(in srgb, var(--vi-brand2) 28%, var(--vi-line));
    }

    .vi-chip.neutral {
        color: var(--vi-muted);
        background: var(--vi-soft);
    }

    .vi-btn-check {
        cursor: pointer;
        gap: 6px;
    }

    .vi-btn-check input {
        margin: 0;
        accent-color: var(--vi-brand);
    }

    .vi-btn.is-compact {
        min-height: 26px;
        padding: 4px 8px;
        font-size: 10.5px;
    }

    .vi-register-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-start;
        gap: 6px;
        padding-top: 10px;
        margin-top: 2px;
        border-top: 1px solid var(--vi-line);
    }

    .vi-actions {
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: flex-start;
        min-width: 0;
    }

    .vi-btn {
        border: 1px solid var(--vi-line);
        background: var(--vi-card);
        color: var(--vi-text);
        min-height: 32px;
        padding: 7px 11px;
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 620;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        line-height: 1.15;
        text-decoration: none;
        transition: background .15s ease, border-color .15s ease, box-shadow .15s ease, transform .15s ease;
        white-space: nowrap;
    }

    .vi-btn:hover {
        background: var(--vi-soft);
        transform: translateY(-1px);
        box-shadow: 0 6px 14px color-mix(in srgb, var(--vi-text) 10%, transparent);
    }

    .vi-btn.primary {
        background: var(--vi-brand);
        border-color: var(--vi-brand);
        color: var(--brand-contrast, #fff);
    }

    .vi-btn.primary:hover {
        background: color-mix(in srgb, var(--vi-brand) 88%, #fff);
        filter: none;
    }

    .vi-btn:disabled,
    .vi-btn.is-disabled {
        opacity: .58;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
        pointer-events: none;
    }

    .vi-pay-comm-actions {
        display: none;
    }

    .vi-form-details {
        border-top: 1px solid var(--vi-line);
        background: var(--vi-softer);
        flex: 0 0 auto;
    }

    .vi-form-details > summary {
        list-style: none;
        cursor: pointer;
        padding: 12px 15px;
        font-size: 13px;
        font-weight: 620;
        color: var(--vi-text);
    }

    .vi-form-details > summary::-webkit-details-marker {
        display: none;
    }

    .vi-form-details > summary .vi-form-summary-sub {
        display: block;
        margin-top: 3px;
        font-size: 11px;
        font-weight: 500;
        color: var(--vi-muted);
    }

    .vi-form-wrap {
        border-top: 1px solid var(--vi-line);
        background: transparent;
    }

    .vi-form-head {
        padding: 12px 15px 0;
    }

    .vi-form-head strong {
        display: block;
        font-size: 13px;
        font-weight: 620;
        color: var(--vi-text);
    }

    .vi-form-head span {
        display: block;
        margin-top: 3px;
        font-size: 11px;
        color: var(--vi-muted);
        line-height: 1.4;
    }

    .vi-form {
        padding: 12px 15px 15px;
        display: grid;
        gap: 10px;
    }

    .vi-form-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .vi-form label {
        display: grid;
        gap: 5px;
        color: var(--vi-muted);
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .vi-form input,
    .vi-form select,
    .vi-form textarea {
        width: 100%;
        border: 1px solid var(--vi-line);
        background: var(--vi-card);
        color: var(--vi-text);
        border-radius: 6px;
        padding: 9px 10px;
        font: inherit;
        font-size: 13px;
        min-width: 0;
        text-transform: none;
        letter-spacing: normal;
        font-weight: 400;
    }

    .vi-form input:focus,
    .vi-form select:focus,
    .vi-form textarea:focus {
        outline: none;
        border-color: color-mix(in srgb, var(--vi-brand) 40%, var(--vi-line));
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--vi-brand) 12%, transparent);
    }

    .vi-form textarea {
        min-height: 72px;
        resize: vertical;
    }

    .vi-form .vi-label-full {
        grid-column: 1 / -1;
    }

    .vi-message {
        display: none;
        border-radius: 6px;
        padding: 9px 10px;
        border: 1px solid var(--vi-line);
        color: var(--vi-text);
        font-size: 12px;
        line-height: 1.45;
        background: var(--vi-card);
    }

    .vi-message.show {
        display: block;
    }

    .vi-empty {
        padding: 28px 18px;
        text-align: center;
        color: var(--vi-muted);
        border: 1px dashed var(--vi-line);
        border-radius: 8px;
        margin: 12px;
        background: var(--vi-soft);
        font-size: 13px;
        line-height: 1.55;
    }

    .vi-empty strong {
        display: block;
        color: var(--vi-text);
        margin-bottom: 6px;
        font-size: 14px;
        font-weight: 620;
    }

    .vi-ref-line {
        margin-top: 6px;
        font-size: 11px;
        color: var(--vi-muted);
    }

    .vi-ref-line b {
        color: var(--vi-text);
        font-weight: 620;
    }

    .vi-pay-comm {
        margin-top: 10px;
        padding: 10px 12px;
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        background: var(--vi-soft);
        display: grid;
        gap: 8px;
    }

    .vi-pay-comm-title {
        font-size: 11px;
        font-weight: 650;
        letter-spacing: .02em;
        text-transform: uppercase;
        color: var(--vi-muted);
    }

    .vi-pay-comm-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px 12px;
    }

    .vi-pay-comm-item small {
        display: block;
        font-size: 10px;
        color: var(--vi-muted);
        margin-bottom: 2px;
    }

    .vi-pay-comm-item strong {
        font-size: 11.5px;
        font-weight: 620;
    }

    .vi-pay-comm-warn {
        font-size: 11px;
        color: var(--vi-red);
        line-height: 1.35;
    }

    .vi-pay-comm-actions {
        display: none;
    }

    .vi-modal-foot {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 8px;
        flex-wrap: wrap;
        flex-shrink: 0;
        padding-top: 12px;
        border-top: 1px solid var(--vi-line);
        background: var(--vi-card);
    }

    .vi-modal-foot .vi-btn.primary {
        background: var(--vi-brand);
        border-color: var(--vi-brand);
        color: var(--brand-contrast, #fff);
    }

    .vi-modal-foot .vi-btn.primary:disabled {
        opacity: 0.72;
        background: var(--vi-muted);
        border-color: var(--vi-muted);
        color: var(--brand-contrast, #fff);
    }

    html[data-proc-theme="dark"] .vi-modal {
        background: var(--vi-card);
    }

    .vi-modal-backdrop {
        position: fixed;
        inset: 0;
        background: color-mix(in srgb, var(--vi-text) 72%, transparent);
        backdrop-filter: blur(3px);
        z-index: 99990;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        isolation: isolate;
        --vi-card: var(--card, #fff);
        --vi-text: var(--text, #0f172a);
        --vi-muted: var(--muted, #64748b);
        --vi-line: var(--line, #e2e8f0);
        --vi-soft: color-mix(in srgb, var(--vi-card) 92%, var(--bg, #f6f8fb));
        --vi-brand: var(--brand, #25346f);
        --vi-brand2: var(--brand2, #0ea5e9);
    }

    .vi-modal-backdrop.is-open {
        display: flex;
    }

    .vi-modal {
        width: min(720px, 100%);
        max-height: min(88vh, 900px);
        overflow: hidden;
        background: var(--vi-card);
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        box-shadow: 0 18px 48px color-mix(in srgb, var(--vi-text) 28%, transparent);
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 12px;
        position: relative;
        z-index: 99991;
    }

    .vi-modal-body {
        overflow: auto;
        display: grid;
        gap: 12px;
        min-height: 0;
        flex: 1 1 auto;
    }

    .vi-modal-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }

    .vi-modal-head h3 {
        margin: 0;
        font-size: 16px;
        font-weight: 650;
    }

    .vi-modal-preview {
        border: 1px solid var(--vi-line);
        border-radius: 8px;
        padding: 12px;
        background: var(--vi-card);
        font-size: 12px;
        line-height: 1.45;
        max-height: 280px;
        overflow: auto;
        isolation: isolate;
    }

    html[data-proc-theme="dark"] .vi-modal-preview {
        background: var(--vi-soft);
    }

    body.vi-modal-open {
        overflow: hidden;
    }

    html[data-proc-theme="dark"] .vi-workspace .vi-btn.primary {
        color: var(--brand-contrast, #fff);
        background: var(--vi-brand);
        border-color: var(--vi-brand);
    }

    @media (max-width: 1080px) {
        .vi-grid {
            grid-template-columns: 1fr;
        }

        .vi-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .vi-hero {
            flex-direction: column;
        }

        .vi-form-grid {
            grid-template-columns: 1fr;
        }

        .vi-register-card {
            gap: 8px;
        }

        .vi-pay-comm-grid {
            grid-template-columns: 1fr;
        }

        .vi-register-top {
            flex-direction: column;
            gap: 6px;
        }

        .vi-actions {
            justify-content: flex-start;
        }
    }
</style>

<div class="vi-workspace">
    <div class="vi-hero">
        <div>
            <h2>Vendor Invoices</h2>
        </div>
        <div class="vi-hero-actions">
            <?php if ($hasFinance): ?>
            <button class="vi-btn" type="button" onclick="procSyncInvoiceFinancePayments(this)">Sync Finance Status</button>
            <?php endif; ?>
            <span class="vi-chip <?= $moduleReady ? 'green' : 'red'; ?>"><?= $moduleReady ? 'Ready' : 'Setup required'; ?></span>
        </div>
    </div>

    <div class="vi-kpis">
        <article class="vi-kpi">
            <span>POs ready</span>
            <strong><?= count($orders); ?></strong>
        </article>
        <article class="vi-kpi">
            <span>Invoices</span>
            <strong><?= count($invoices); ?></strong>
        </article>
        <article class="vi-kpi">
            <span><?= $hasFinance ? 'Pending Finance' : 'Pending payment'; ?></span>
            <strong><?= (int) $kpiPendingFinance; ?></strong>
        </article>
        <article class="vi-kpi">
            <span>Paid</span>
            <strong><?= (int) $kpiPaid; ?></strong>
        </article>
    </div>

    <?php if (!$moduleReady): ?>
        <div class="vi-empty">
            <strong>Invoice tables unavailable</strong>
        </div>
    <?php else: ?>
        <div class="vi-grid">
            <section class="vi-panel">
                <div class="vi-panel-head">
                    <div>
                        <div class="vi-panel-title">Purchase orders</div>
                    </div>
                    <span class="vi-chip blue"><?= count($orders); ?></span>
                </div>
                <div class="vi-list">
                    <?php if (empty($orders)): ?>
                        <div class="vi-empty"><strong>No purchase orders</strong></div>
                    <?php endif; ?>
                    <?php foreach ($orders as $po): ?>
                        <?php
                        $poInvoiceCount = isset($invoiceCountByPo[(int) ($po['id'] ?? 0)])
                            ? (int) $invoiceCountByPo[(int) $po['id']]
                            : 0;
                        $poHandoff = proc_po_invoice_handoff_summary((int) ($po['id'] ?? 0), $invoices);
                        ?>
                        <article
                            class="vi-po-card"
                            data-po-id="<?= (int) $po['id']; ?>"
                            data-po-no="<?= esc($po['po_no'] ?? '', 'attr'); ?>"
                            data-vendor-name="<?= esc($po['vendor_name'] ?? '', 'attr'); ?>"
                            data-total="<?= esc((string) ($po['total_amount'] ?? 0), 'attr'); ?>"
                            data-invoice-count="<?= (int) $poInvoiceCount; ?>"
                            onclick="procSelectPoFromCard(this)"
                        >
                            <div>
                                <strong><?= esc($po['po_no'] ?? 'PO'); ?></strong>
                                <p><?= esc($po['vendor_name'] ?? 'Vendor'); ?> · <?= esc($po['request_no'] ?? ''); ?></p>
                                <div class="vi-po-meta">
                                    <span>Amount <b><?= proc_invoice_money($po['total_amount'] ?? 0); ?></b></span>
                                    <span>Invoices <b><?= (int) $poInvoiceCount; ?></b></span>
                                </div>
                                <div class="vi-status-group">
                                    <?php if ($hasFinance): ?>
                                    <?= proc_invoice_chip($poHandoff['finance_sent'] ? 'sent' : 'pending', $poHandoff['finance_sent'] ? 'Finance Sent' : 'Finance Pending'); ?>
                                    <?php endif; ?>
                                    <?php if ($hasInventory): ?>
                                    <?= proc_invoice_chip($poHandoff['inventory_sent'] ? 'sent' : 'pending', $poHandoff['inventory_sent'] ? 'Inventory Sent' : 'Inventory Pending'); ?>
                                    <?php endif; ?>
                                    <?php if (!$hasFinance && !$hasInventory): ?>
                                    <?= proc_invoice_chip('sent', 'Stored in Procurement'); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <details class="vi-form-details" style="display:none;" hidden>
                    <summary>
                        Record invoice
                        <span class="vi-form-summary-sub">Invoice details</span>
                    </summary>
                <div class="vi-form-wrap">
                    <form class="vi-form" data-proc-invoice-receive-form enctype="multipart/form-data">
                        <div class="vi-message" data-form-msg></div>
                        <div class="vi-form-grid">
                            <label>Purchase Order
                                <select name="po_id" id="procInvoicePoSelect" required>
                                    <option value="">Select PO</option>
                                    <?php foreach ($orders as $po): ?>
                                        <option value="<?= (int) $po['id']; ?>" data-total="<?= esc((string) ($po['total_amount'] ?? 0), 'attr'); ?>"><?= esc(($po['po_no'] ?? 'PO') . ' · ' . ($po['vendor_name'] ?? 'Vendor')); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Invoice Type
                                <select name="invoice_type" required>
                                    <option value="final">Final Invoice</option>
                                    <option value="advance">Advance / Proforma Invoice</option>
                                    <option value="partial">Partial Invoice</option>
                                    <option value="balance">Balance Invoice</option>
                                </select>
                            </label>
                            <label>Vendor Invoice No
                                <input type="text" name="invoice_no" required placeholder="As printed on vendor bill">
                            </label>
                            <label>Invoice Date
                                <input type="date" name="invoice_date" value="<?= esc(date('Y-m-d'), 'attr'); ?>" required>
                            </label>
                            <label>Taxable Amount
                                <input type="number" step="0.01" min="0" name="subtotal_amount" id="procInvoiceSubtotal" placeholder="0.00">
                            </label>
                            <label>Tax Amount
                                <input type="number" step="0.01" min="0" name="tax_amount" placeholder="0.00">
                            </label>
                            <label>Total Amount
                                <input type="number" step="0.01" min="0" name="total_amount" id="procInvoiceTotal" required placeholder="0.00">
                            </label>
                            <label>Document Quality
                                <select name="document_quality" required>
                                    <option value="clear">Clear</option>
                                    <option value="partially_readable">Partially Readable</option>
                                    <option value="unreadable">Unreadable</option>
                                    <option value="missing_pages">Missing Pages</option>
                                </select>
                            </label>
                            <label>GRN / Receiving Reference
                                <input type="text" name="grn_reference" placeholder="Required for final invoice after goods receipt">
                            </label>
                            <label class="vi-label-full">Invoice File
                                <input type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp,.xls,.xlsx" required>
                            </label>
                        </div>
                        <label class="vi-label-full">Remarks
                            <textarea name="remarks" placeholder="Notes about clarity, mismatch, delivery, or payment terms"></textarea>
                        </label>
                        <div class="vi-actions">
                            <button class="vi-btn primary" type="submit">Save Invoice</button>
                        </div>
                    </form>
                </div>
                </details>
            </section>

            <section class="vi-panel">
                <div class="vi-panel-head">
                    <div>
                        <div class="vi-panel-title">Tagged invoices</div>
                        <div class="vi-panel-sub" id="viInvoicePanelSub">Select a purchase order</div>
                    </div>
                    <span class="vi-chip" id="viInvoiceVisibleCount">0 shown</span>
                </div>
                <div class="vi-selected-banner" id="viSelectedPoBanner">
                    <div>Selected PO <strong id="viSelectedPoLabel">—</strong></div>
                    <button class="vi-btn" type="button" onclick="procClearPoInvoiceFilter()">Clear</button>
                </div>
                <div class="vi-list vi-list-fill" id="viInvoiceRegisterList">
                    <div class="vi-empty" id="viInvoiceEmptyPrompt"><strong>No purchase order selected</strong></div>
                    <div class="vi-empty" id="viInvoiceEmptyForPo" style="display:none;"><strong>No invoices for this PO</strong></div>
                    <?php if (empty($invoices)): ?>
                        <div class="vi-empty" id="viInvoiceEmptyAll" style="display:none;"><strong>No invoices</strong></div>
                    <?php endif; ?>
                    <?php foreach ($invoices as $invoice): ?>
                        <?php
                        $actionState = proc_invoice_action_state($invoice);
                        $handoff = proc_invoice_handoff_state($invoice);
                        $isPaid = strtolower((string) ($invoice['finance_payment_status'] ?? '')) === 'paid';
                        $payRef = trim((string) ($invoice['payment_reference_no'] ?? ($invoice['finance_payment_ref'] ?? '')));
                        $mailState = proc_invoice_payment_mail_state($invoice);
                        $paidAmount = (float) ($invoice['paid_amount'] ?? ($invoice['total_amount'] ?? 0));
                        $paidAt = trim((string) ($invoice['finance_paid_at'] ?? ($invoice['payment_date'] ?? '')));
                        ?>
                        <article
                            class="vi-register-card<?= $isPaid ? ' is-paid' : ''; ?>"
                            data-po-id="<?= (int) ($invoice['po_id'] ?? 0); ?>"
                            data-invoice-id="<?= (int) ($invoice['id'] ?? 0); ?>"
                        >
                            <div class="vi-register-main">
                                <div class="vi-register-top">
                                    <div>
                                        <strong><?= esc($invoice['invoice_no'] ?? 'Invoice'); ?></strong>
                                        <small><?= esc($invoice['vendor_name'] ?? 'Vendor'); ?> · PO <?= esc($invoice['po_no'] ?? ''); ?> · <?= esc(ucfirst((string) ($invoice['invoice_type'] ?? 'final'))); ?></small>
                                    </div>
                                    <div class="vi-register-amount"><?= proc_invoice_money($invoice['total_amount'] ?? 0); ?></div>
                                </div>
                                <div class="vi-status-group">
                                    <?php if ($hasFinance): ?>
                                    <?= proc_invoice_chip($handoff['finance_sent'] ? 'sent' : 'pending', $handoff['finance_sent'] ? 'Finance Sent' : 'Finance Pending'); ?>
                                    <?php endif; ?>
                                    <?php if ($hasInventory): ?>
                                    <?= proc_invoice_chip($handoff['inventory_sent'] ? 'sent' : 'pending', $handoff['inventory_sent'] ? 'Inventory Sent' : 'Inventory Pending'); ?>
                                    <?php endif; ?>
                                    <?php if (!$hasFinance && !$hasInventory): ?>
                                    <?= proc_invoice_chip('sent', 'Stored in Procurement'); ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($isPaid && $payRef !== ''): ?>
                                    <div class="vi-ref-line">Payment ref <b><?= esc($payRef); ?></b></div>
                                <?php elseif ($actionState['already_sent'] && !$isPaid): ?>
                                    <div class="vi-ref-line"><?php
                                        if ($hasFinance && $hasInventory) {
                                            echo 'Sent to Finance and Inventory';
                                        } elseif ($hasFinance) {
                                            echo 'Sent to Finance';
                                        } elseif ($hasInventory) {
                                            echo 'Sent to Inventory';
                                        } else {
                                            echo 'Recorded in Procurement';
                                        }
                                    ?></div>
                                <?php elseif ($actionState['bad_document']): ?>
                                    <div class="vi-ref-line"><?= $hasFinance
                                        ? 'Document quality blocks Finance send until corrected'
                                        : 'Document quality must be corrected before recording'; ?></div>
                                <?php endif; ?>
                                <?php if ($mailState['show_payment_comm']): ?>
                                    <div class="vi-pay-comm">
                                        <div class="vi-pay-comm-title">Vendor payment communication</div>
                                        <div class="vi-pay-comm-grid">
                                            <div class="vi-pay-comm-item"><small>Payment Status</small><strong><?= esc(ucwords(str_replace('_', ' ', (string) ($invoice['finance_payment_status'] ?? 'unknown')))); ?></strong></div>
                                            <div class="vi-pay-comm-item"><small>Paid Amount</small><strong><?= proc_invoice_money($paidAmount); ?></strong></div>
                                            <div class="vi-pay-comm-item"><small>Payment Date</small><strong><?= esc($paidAt !== '' ? $paidAt : '—'); ?></strong></div>
                                            <div class="vi-pay-comm-item"><small>Reference / UTR</small><strong><?= esc($payRef !== '' ? $payRef : '—'); ?></strong></div>
                                            <div class="vi-pay-comm-item"><small>Payment Advice</small><strong><?= esc(ucwords(str_replace('_', ' ', $mailState['advice_status']))); ?></strong></div>
                                            <div class="vi-pay-comm-item"><small>Vendor Mail</small><strong><?= esc(ucwords(str_replace('_', ' ', $mailState['mail_status']))); ?></strong></div>
                                            <?php if (!empty($invoice['vendor_payment_mail_sent_at'])): ?>
                                                <div class="vi-pay-comm-item"><small>Sent At</small><strong><?= esc($invoice['vendor_payment_mail_sent_at']); ?></strong></div>
                                            <?php endif; ?>
                                            <?php if (!empty($invoice['payment_advice_url'])): ?>
                                                <div class="vi-pay-comm-item"><small>Advice File</small><strong><a class="vi-btn is-compact" href="<?= esc($invoice['payment_advice_url']); ?>" target="_blank" rel="noopener">View</a></strong></div>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!$mailState['can_send'] && !$mailState['can_resend'] && !empty($mailState['reasons'])): ?>
                                            <div class="vi-pay-comm-warn"><?= esc(implode(' ', $mailState['reasons'])); ?></div>
                                        <?php elseif (!empty($invoice['vendor_payment_mail_error'])): ?>
                                            <div class="vi-pay-comm-warn"><?= esc($invoice['vendor_payment_mail_error']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="vi-register-foot">
                                <div class="vi-actions">
                                <?php if (!empty($invoice['attachment_path'])): ?>
                                    <a class="vi-btn" href="<?= base_url($invoice['attachment_path']); ?>" target="_blank" rel="noopener">View File</a>
                                <?php endif; ?>
                                <?php if ($isPaid): ?>
                                    <button class="vi-btn" type="button" <?= $mailState['can_preview'] ? '' : 'disabled'; ?> onclick="procPreviewPaymentReceipt(<?= (int) $invoice['id']; ?>)">Preview Payment Email</button>
                                    <button class="vi-btn primary" type="button" <?= $mailState['can_send'] ? '' : 'disabled'; ?> onclick="procSendPaymentReceipt(this, <?= (int) $invoice['id']; ?>)">Send Receipt to Vendor</button>
                                    <?php if ($mailState['can_resend']): ?>
                                        <button class="vi-btn" type="button" onclick="procResendPaymentReceipt(this, <?= (int) $invoice['id']; ?>)">Resend Receipt</button>
                                    <?php endif; ?>
                                    <?php if ($mailState['show_payment_comm']): ?>
                                        <button class="vi-btn" type="button" onclick="procViewPaymentMailLog(<?= (int) $invoice['id']; ?>)">View Mail Log</button>
                                    <?php endif; ?>
                                <?php elseif ($actionState['bad_document']): ?>
                                    <button class="vi-btn" type="button" onclick="procRequestInvoiceCorrection(this, <?= (int) $invoice['id']; ?>)">Request Better Copy</button>
                                <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    <?php endif; ?>
</div>

<div class="vi-modal-backdrop" id="viPaymentEmailModal" aria-hidden="true">
    <div class="vi-modal" role="dialog" aria-modal="true" aria-labelledby="viPaymentEmailTitle">
        <div class="vi-modal-head">
            <h3 id="viPaymentEmailTitle">Payment receipt email preview</h3>
            <button class="vi-btn" type="button" onclick="procClosePaymentEmailModal()">Close</button>
        </div>
        <div class="vi-modal-body">
            <div class="vi-pay-comm-grid" id="viPaymentEmailMeta"></div>
            <div class="vi-modal-preview" id="viPaymentEmailBody"></div>
            <div class="vi-pay-comm-warn" id="viPaymentEmailWarnings" style="display:none;"></div>
        </div>
        <div class="vi-modal-foot">
            <button class="vi-btn primary" type="button" id="viPaymentEmailSendBtn" onclick="procConfirmSendPaymentReceipt()">Send Email to Vendor</button>
            <button class="vi-btn" type="button" onclick="procClosePaymentEmailModal()">Cancel</button>
        </div>
    </div>
</div>

<script>
(function () {
    var select = document.getElementById('procInvoicePoSelect');
    if (select && !select.dataset.viFilterBound) {
        select.dataset.viFilterBound = '1';
        select.addEventListener('change', function () {
            var poId = select.value || '';
            if (!poId) {
                if (typeof window.procClearPoInvoiceFilter === 'function') {
                    window.procClearPoInvoiceFilter();
                }
                return;
            }
            var card = document.querySelector('.vi-po-card[data-po-id="' + poId + '"]');
            if (card && typeof window.procSelectPoFromCard === 'function') {
                window.procSelectPoFromCard(card, false);
            } else if (typeof window.procSelectPoForInvoice === 'function') {
                window.procSelectPoForInvoice(poId);
            }
        });
    }
    if (typeof window.procFilterInvoicesByPo === 'function') {
        window.procFilterInvoicesByPo('');
    }
})();
</script>
