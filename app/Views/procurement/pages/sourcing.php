<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$rows = isset($sourcing_requests) && is_array($sourcing_requests) ? $sourcing_requests : array();

if (empty($rows)) {
    try {
        $fallbackBrandId = 0;

        if (isset($brand_id) && (int) $brand_id > 0) {
            $fallbackBrandId = (int) $brand_id;
        } elseif (isset($brandId) && (int) $brandId > 0) {
            $fallbackBrandId = (int) $brandId;
        } elseif (isset($procurement_user) && is_array($procurement_user) && isset($procurement_user['brand_id']) && (int) $procurement_user['brand_id'] > 0) {
            $fallbackBrandId = (int) $procurement_user['brand_id'];
        } elseif (function_exists('session')) {
            $sessionBrandId = session()->get('procurement_brand_id');
            if ((int) $sessionBrandId <= 0) {
                $sessionBrandId = session()->get('brand_id');
            }
            if ((int) $sessionBrandId > 0) {
                $fallbackBrandId = (int) $sessionBrandId;
            }
        }

        if ($fallbackBrandId > 0 && class_exists('\App\Models\ProcurementSourcingModel')) {
            $sourcingModel = new \App\Models\ProcurementSourcingModel();
            if (method_exists($sourcingModel, 'sourcingRequests')) {
                $rows = $sourcingModel->sourcingRequests($fallbackBrandId);
            }
        }
    } catch (\Throwable $e) {
        $rows = is_array($rows) ? $rows : array();
    }
}

if (!function_exists('sw_safe')) {
    function sw_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }

        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('sw_label')) {
    function sw_label($value)
    {
        if (function_exists('proc_label')) {
            return proc_label($value);
        }

        return ucwords(str_replace('_', ' ', (string) $value));
    }
}

if (!function_exists('sw_date')) {
    function sw_date($value)
    {
        if (empty($value)) {
            return '-';
        }

        $time = strtotime((string) $value);

        return $time ? date('d M Y', $time) : (string) $value;
    }
}

if (!function_exists('sw_status')) {
    function sw_status($row)
    {
        $status = isset($row['sourcing_status']) ? trim((string) $row['sourcing_status']) : '';
        $status = strtolower($status);

        if ($status === '') {
            return 'ready_for_rfq';
        }

        /*
         * Keep one professional five-stage sourcing language across the list,
         * filter dropdown and progress timeline. Older/internal statuses are
         * safely grouped into these standard stages.
         */
        if (in_array($status, array('budget_pending', 'accepted', 'started', 'pending', 'sourcing_started', 'budget_estimated', 'ready_for_rfq', 'in_progress'), true)) {
            return 'ready_for_rfq';
        }

        if (in_array($status, array('rfq_created', 'rfq_sent', 'quotation_pending'), true)) {
            return 'rfq_created';
        }

        if (in_array($status, array('quotation_received', 'quotation_comparison', 'vendor_recommended', 'vendor_selected'), true)) {
            return 'quotation_received';
        }

        if (in_array($status, array('finance_pending', 'finance_approval_pending', 'finance_approved', 'finance_rejected', 'revision_required'), true)) {
            return 'finance_handoff';
        }

        if (in_array($status, array('po_generated', 'po_created', 'po_sent', 'awaiting_delivery', 'partially_received', 'received', 'closed'), true)) {
            return 'po_created';
        }

        return 'ready_for_rfq';
    }
}

if (!function_exists('sw_tone')) {
    function sw_tone($status)
    {
        $status = strtolower((string) $status);

        if ($status === 'ready_for_rfq') {
            return 'info';
        }

        if ($status === 'rfq_created') {
            return 'purple';
        }

        if ($status === 'quotation_received') {
            return 'success';
        }

        if ($status === 'finance_handoff') {
            return 'indigo';
        }

        if ($status === 'po_created') {
            return 'success';
        }

        return 'muted';
    }
}

if (!function_exists('sw_step_index')) {
    function sw_step_index($status, $hasFinance = true)
    {
        $status = strtolower((string) $status);
        $hasFinance = (bool) $hasFinance;

        if ($status === 'ready_for_rfq') {
            return 1;
        }

        if ($status === 'rfq_created') {
            return 2;
        }

        if ($status === 'quotation_received') {
            return 3;
        }

        if ($hasFinance) {
            if ($status === 'finance_handoff') {
                return 4;
            }
            if ($status === 'po_created') {
                return 5;
            }
        } else {
            // No Finance module: Quotation → PO (skip Finance node).
            if ($status === 'finance_handoff') {
                return 3;
            }
            if ($status === 'po_created') {
                return 4;
            }
        }

        return 1;
    }
}

if (!function_exists('sw_stage_label')) {
    function sw_stage_label($status, $hasFinance = true)
    {
        $status = strtolower((string) $status);
        if (!$hasFinance && $status === 'finance_handoff') {
            return 'Award Approval';
        }
        return sw_label($status);
    }
}

if (!function_exists('sw_next_action')) {
    function sw_next_action($status, $hasFinance = true)
    {
        $status = strtolower((string) $status);
        $hasFinance = (bool) $hasFinance;

        if ($status === 'ready_for_rfq') {
            return array(
                'label' => 'Create RFQ',
                'page' => 'rfq'
            );
        }

        if ($status === 'rfq_created') {
            return array(
                'label' => 'Review Quotations',
                'page' => 'quotations'
            );
        }

        if ($status === 'quotation_received') {
            return $hasFinance
                ? array('label' => 'Send to Finance', 'page' => 'finance-handoff')
                : array('label' => 'Approve Award', 'page' => 'quotations');
        }

        if ($status === 'finance_handoff') {
            return $hasFinance
                ? array('label' => 'Open Finance Handoff', 'page' => 'finance-handoff')
                : array('label' => 'Create Purchase Order', 'page' => 'purchase-orders');
        }

        return array(
            'label' => 'Open Purchase Order',
            'page' => 'purchase-orders'
        );
    }
}

if (!function_exists('sw_priority_tone')) {
    function sw_priority_tone($priority)
    {
        $priority = strtolower((string) $priority);

        if ($priority === 'urgent' || $priority === 'high') {
            return 'danger';
        }

        if ($priority === 'low') {
            return 'muted';
        }

        return 'info';
    }
}

$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}

$total = count($rows);
$readyCount = 0;
$rfqCount = 0;
$quoteCount = 0;
$financeCount = 0;
$poCount = 0;

foreach ($rows as $row) {
    $status = strtolower(sw_status($row));

    if ($status === 'ready_for_rfq') {
        $readyCount++;
    } elseif ($status === 'rfq_created') {
        $rfqCount++;
    } elseif ($status === 'quotation_received') {
        $quoteCount++;
    } elseif ($status === 'finance_handoff') {
        $financeCount++;
    } elseif ($status === 'po_created') {
        $poCount++;
    }
}
?>

<style>
/* =========================================================
   Sourcing Workspace - Professional Compact Layout
   ========================================================= */

.sw-page {
    width: 100%;
    max-width: 100%;
    overflow: hidden;
    display: grid;
    gap: 14px;
}

.sw-head {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 14px;
    align-items: end;
}

.sw-title h2 {
    margin: 0;
    color: var(--text);
    font-size: 21px;
    line-height: 1.2;
    font-weight: 650;
    letter-spacing: -.015em;
}

.sw-title p {
    margin: 6px 0 0;
    color: var(--muted);
    font-size: 12.5px;
    line-height: 1.45;
    font-weight: 450;
}

.sw-head-actions {
    display: flex;
    gap: 8px;
    justify-content: flex-end;
    flex-wrap: wrap;
    max-width: none;
    min-width: 0;
}

.sw-btn {
    height: 36px;
    padding: 0 13px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: var(--card);
    color: var(--text);
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 550;
    white-space: nowrap;
    transition: background .15s ease, border-color .15s ease, transform .15s ease;
}

.sw-btn:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--brand) 24%, var(--line));
}

.sw-btn.primary {
    background: var(--brand);
    border-color: var(--brand);
    color: #fff;
}

.sw-btn.soft {
    background: color-mix(in srgb, var(--brand) 6%, var(--card));
    border-color: color-mix(in srgb, var(--brand) 18%, var(--line));
    color: var(--brand);
}

.sw-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px;
}

.sw-metric {
    border: 1px solid color-mix(in srgb, var(--line) 88%, transparent);
    border-radius: 14px;
    background: var(--card);
    padding: 13px 14px;
    box-shadow: 0 8px 22px rgba(15, 23, 42, .035);
}

.sw-metric span {
    display: block;
    color: var(--muted);
    font-size: 10px;
    line-height: 1.2;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .055em;
}

.sw-metric strong {
    display: block;
    margin-top: 7px;
    color: var(--text);
    font-size: 22px;
    line-height: 1;
    font-weight: 650;
}

.sw-panel {
    border: 1px solid color-mix(in srgb, var(--line) 88%, transparent);
    border-radius: 18px;
    background: var(--card);
    box-shadow: 0 12px 34px rgba(15, 23, 42, .045);
    overflow: hidden;
}

.sw-toolbar {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 240px minmax(240px, 360px);
    gap: 12px;
    align-items: center;
    padding: 14px 16px;
    border-bottom: 1px solid var(--line);
    background: linear-gradient(180deg, color-mix(in srgb, var(--card) 98%, var(--bg)), color-mix(in srgb, var(--card) 94%, var(--bg)));
}

.sw-toolbar-title strong {
    display: block;
    color: var(--text);
    font-size: 14px;
    font-weight: 650;
}

.sw-toolbar-title span {
    display: block;
    margin-top: 3px;
    color: var(--muted);
    font-size: 11.5px;
    font-weight: 450;
}

.sw-input,
.sw-select {
    width: 100%;
    height: 39px;
    border: 1px solid color-mix(in srgb, var(--line) 92%, transparent);
    border-radius: 11px;
    background: var(--card);
    color: var(--text);
    outline: none;
    font-size: 13px;
    font-weight: 500;
}

.sw-input {
    padding: 0 13px;
}

.sw-select {
    padding: 0 36px 0 13px;
    cursor: pointer;
    appearance: none;
    -webkit-appearance: none;
    background-image:
        linear-gradient(45deg, transparent 50%, var(--muted) 50%),
        linear-gradient(135deg, var(--muted) 50%, transparent 50%);
    background-position:
        calc(100% - 17px) 16px,
        calc(100% - 12px) 16px;
    background-size: 5px 5px, 5px 5px;
    background-repeat: no-repeat;
}

.sw-input:focus,
.sw-select:focus {
    border-color: color-mix(in srgb, var(--brand) 42%, var(--line));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 12%, transparent);
}

.sw-list {
    display: grid;
    gap: 10px;
    padding: 12px;
}

.sw-ticket {
    border: 1px solid color-mix(in srgb, var(--line) 90%, transparent);
    border-radius: 16px;
    background: color-mix(in srgb, var(--card) 98%, var(--bg));
    padding: 14px;
    display: grid;
    gap: 12px;
    transition: background .15s ease, box-shadow .15s ease, border-color .15s ease, transform .15s ease;
}

.sw-ticket:hover {
    background: color-mix(in srgb, var(--brand) 2.5%, var(--card));
    border-color: color-mix(in srgb, var(--brand) 18%, var(--line));
    box-shadow: 0 12px 28px rgba(15, 23, 42, .06);
    transform: translateY(-1px);
}

.sw-ticket-top {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 12px;
    align-items: start;
}

.sw-code {
    display: inline-flex;
    width: fit-content;
    max-width: 100%;
    color: var(--brand);
    font-size: 12px;
    font-weight: 600;
    line-height: 1.25;
    white-space: nowrap;
}

.sw-ticket h3 {
    margin: 5px 0 0;
    color: var(--text);
    font-size: 15px;
    line-height: 1.35;
    font-weight: 650;
    word-break: break-word;
}

.sw-stage {
    align-items: center;
    gap: 7px;
    width: fit-content;
    max-width: 100%;
    padding: 6px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
}

.sw-stage::before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 999px;
    background: currentColor;
}

.sw-stage.info {
    color: #1d4ed8;
    border: 1px solid color-mix(in srgb, #2563eb 24%, var(--line));
    background: color-mix(in srgb, #2563eb 8%, var(--card));
}

.sw-stage.purple {
    color: #6d28d9;
    border: 1px solid color-mix(in srgb, #7c3aed 24%, var(--line));
    background: color-mix(in srgb, #7c3aed 8%, var(--card));
}

.sw-stage.indigo {
    color: #4338ca;
    border: 1px solid color-mix(in srgb, #4f46e5 24%, var(--line));
    background: color-mix(in srgb, #4f46e5 8%, var(--card));
}

.sw-stage.success {
    color: #15803d;
    border: 1px solid color-mix(in srgb, #16a34a 24%, var(--line));
    background: color-mix(in srgb, #16a34a 8%, var(--card));
}

.sw-stage.danger {
    color: #dc2626;
    border: 1px solid color-mix(in srgb, #dc2626 24%, var(--line));
    background: color-mix(in srgb, #dc2626 8%, var(--card));
}

.sw-stage.muted {
    color: var(--muted);
    border: 1px solid var(--line);
    background: var(--card);
}

/* Compact workflow indicator */
.sw-progress {
    --sw-done: #16a34a;
    --sw-current: var(--brand);
    --sw-pending: color-mix(in srgb, var(--muted) 30%, var(--line));
    display: grid;
    grid-template-columns: 58px minmax(18px, 1fr) 42px minmax(18px, 1fr) 70px minmax(18px, 1fr) 56px minmax(18px, 1fr) 32px;
    align-items: start;
    gap: 0;
    width: 100%;
    padding: 9px 10px;
    border: 1px solid color-mix(in srgb, var(--line) 82%, transparent);
    border-radius: 13px;
    background: color-mix(in srgb, var(--bg) 42%, var(--card));
}

/* 4-step flow (no Finance): equal columns, connectors via ::after */
.sw-progress.is-four-step {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    align-items: start !important;
    column-gap: 0 !important;
    justify-items: center !important;
}

.sw-progress.is-four-step > .sw-progress-line {
    display: none !important;
}

.sw-progress.is-four-step > .sw-progress-node {
    position: relative !important;
    width: 100% !important;
    max-width: none !important;
    justify-items: center !important;
    z-index: 1;
}

.sw-progress.is-four-step > .sw-progress-node:not(:last-of-type)::after {
    content: '';
    position: absolute;
    top: 8px;
    left: calc(50% + 14px);
    width: calc(100% - 28px);
    height: 2px;
    border-radius: 999px;
    background: var(--sw-pending);
    z-index: 0;
}

.sw-progress.is-four-step > .sw-progress-node.done:not(:last-of-type)::after,
.sw-progress.is-four-step > .sw-progress-node.current:not(:last-of-type)::after {
    background: color-mix(in srgb, var(--sw-done) 70%, var(--line));
}

.sw-progress-node {
    display: grid;
    justify-items: center;
    gap: 5px;
    min-width: 0;
}

.sw-progress-node i {
    width: 18px;
    height: 18px;
    border-radius: 999px;
    display: grid;
    place-items: center;
    background: var(--sw-pending);
    color: var(--muted);
    font-style: normal;
    font-size: 9.5px;
    line-height: 1;
    font-weight: 650;
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--line) 80%, transparent);
}

.sw-progress-node b {
    color: var(--muted);
    font-size: 10.5px;
    line-height: 1.1;
    font-weight: 500;
    text-align: center;
    white-space: normal;
}

.sw-progress-node.done i {
    background: color-mix(in srgb, var(--sw-done) 14%, var(--card));
    color: var(--sw-done);
    box-shadow: inset 0 0 0 1px color-mix(in srgb, var(--sw-done) 34%, transparent);
}

.sw-progress-node.done b {
    color: var(--text);
}

.sw-progress-node.current i {
    background: var(--sw-current);
    color: #fff;
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--sw-current) 13%, transparent);
}

.sw-progress-node.current b {
    color: var(--text);
    font-weight: 600;
}

.sw-progress-line {
    height: 2px;
    background: var(--sw-pending);
    margin-top: 8px;
    border-radius: 999px;
}

.sw-progress-line.done {
    background: color-mix(in srgb, var(--sw-done) 70%, var(--line));
}

.sw-bottom {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 12px;
    align-items: end;
}

.sw-facts {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
}

.sw-fact {
    min-width: 0;
    border: 1px solid color-mix(in srgb, var(--line) 82%, transparent);
    border-radius: 11px;
    background: var(--card);
    padding: 9px 10px;
}

.sw-fact span {
    display: block;
    color: var(--muted);
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .05em;
}

.sw-fact strong {
    display: block;
    margin-top: 5px;
    color: var(--text);
    font-size: 12.5px;
    line-height: 1.3;
    font-weight: 550;
    white-space: normal;
    word-break: break-word;
}

.sw-actions {
    display: flex;
    gap: 7px;
    justify-content: flex-end;
    flex-wrap: wrap;
}

.sw-action {
    min-height: 36px;
    padding: 8px 12px;
    border: 1px solid color-mix(in srgb, var(--brand) 24%, var(--line));
    border-radius: 10px;
    background: color-mix(in srgb, var(--brand) 7%, var(--card));
    color: var(--brand);
    cursor: pointer;
    font-size: 12px;
    line-height: 1.2;
    font-weight: 600;
    white-space: nowrap;
    transition: background .15s ease, border-color .15s ease, transform .15s ease;
}

.sw-action:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--brand) 36%, var(--line));
}

.sw-action.primary {
    background: var(--brand);
    border-color: var(--brand);
    color: #fff;
}

.sw-empty {
    margin: 12px;
    padding: 28px 18px;
    border: 1px dashed var(--line);
    border-radius: 16px;
    background: color-mix(in srgb, var(--bg) 55%, var(--card));
    text-align: center;
}

.sw-empty strong {
    display: block;
    color: var(--text);
    font-size: 15px;
    font-weight: 650;
}

.sw-empty span {
    display: block;
    margin-top: 6px;
    color: var(--muted);
    font-size: 12.5px;
}

@media (max-width: 1120px) {
    .sw-head,
    .sw-bottom {
        grid-template-columns: 1fr;
    }

    .sw-head-actions,
    .sw-actions {
        justify-content: flex-start;
    }

    .sw-facts {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .sw-progress {
        grid-template-columns: 52px minmax(14px, 1fr) 38px minmax(14px, 1fr) 64px minmax(14px, 1fr) 52px minmax(14px, 1fr) 30px;
    }
}

@media (max-width: 860px) {
    .sw-toolbar {
        grid-template-columns: 1fr;
    }

    .sw-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .sw-ticket-top {
        grid-template-columns: 1fr;
    }

    .sw-progress {
        overflow-x: auto;
        grid-template-columns: 58px 64px 42px 64px 70px 64px 56px 64px 32px;
        padding-bottom: 10px;
    }

    .sw-progress.is-four-step {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    }

    .sw-progress.is-four-step > .sw-progress-line {
        display: none !important;
    }
}

@media (max-width: 560px) {
    .sw-metrics,
    .sw-facts {
        grid-template-columns: 1fr;
    }

    .sw-actions {
        display: grid;
        grid-template-columns: 1fr;
    }

    .sw-action,
    .sw-btn {
        width: 100%;
    }
}


/* =========================================================
   Safe responsive polish - CSS only
   Keeps existing PHP, IDs, data attributes and JS hooks intact
   ========================================================= */
.sw-page,
.sw-page * ,
.sw-page *::before,
.sw-page *::after {
    box-sizing: border-box;
}

.sw-page,
.sw-panel,
.sw-list,
.sw-ticket,
.sw-toolbar,
.sw-ticket-top,
.sw-bottom,
.sw-facts,
.sw-progress {
    min-width: 0;
    max-width: 100%;
}

.sw-page {
    overflow-x: hidden;
}

.sw-panel,
.sw-ticket,
.sw-metric,
.sw-fact,
.sw-empty,
.sw-progress,
.sw-btn,
.sw-input,
.sw-select,
.sw-action {
    border-radius: 8px;
}

.sw-head {
    grid-template-columns: minmax(0, 1fr) auto;
}

.sw-head-actions,
.sw-actions {
    min-width: 0;
}

.sw-btn,
.sw-action {
    min-width: 0;
    max-width: 100%;
}

.sw-toolbar {
    grid-template-columns: minmax(0, 1fr) minmax(0, 220px) minmax(0, 320px);
    overflow: hidden;
}

.sw-toolbar-title,
.sw-toolbar-title strong,
.sw-toolbar-title span {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sw-input,
.sw-select {
    min-width: 0;
    max-width: 100%;
}

.sw-list {
    overflow: hidden;
}

.sw-ticket {
    overflow: hidden;
}

.sw-ticket-top {
    grid-template-columns: minmax(0, 1fr) max-content;
}

.sw-code,
.sw-ticket h3,
.sw-fact strong {
    min-width: 0;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sw-code,
.sw-fact strong {
    white-space: nowrap;
}

.sw-ticket h3 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.sw-stage {
    display: inline-flex;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sw-progress {
    overflow-x: hidden !important;
    grid-template-columns:
        minmax(0, .9fr) minmax(8px, .38fr)
        minmax(0, .7fr) minmax(8px, .38fr)
        minmax(0, 1fr) minmax(8px, .38fr)
        minmax(0, .85fr) minmax(8px, .38fr)
        minmax(0, .55fr) !important;
}

.sw-progress.is-four-step {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    align-items: start !important;
    justify-items: center !important;
}

.sw-progress.is-four-step > .sw-progress-line {
    display: none !important;
}

.sw-progress.is-four-step > .sw-progress-node {
    position: relative !important;
    width: 100% !important;
}

.sw-progress.is-four-step > .sw-progress-node:not(:last-of-type)::after {
    content: '';
    position: absolute;
    top: 8px;
    left: calc(50% + 14px);
    width: calc(100% - 28px);
    height: 2px;
    border-radius: 999px;
    background: var(--sw-pending, #cbd5e1);
}

.sw-progress.is-four-step > .sw-progress-node.done:not(:last-of-type)::after,
.sw-progress.is-four-step > .sw-progress-node.current:not(:last-of-type)::after {
    background: color-mix(in srgb, #16a34a 70%, var(--line, #e2e8f0));
}

.sw-progress-node,
.sw-progress-node b,
.sw-progress-line {
    min-width: 0;
}

.sw-progress-node b {
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sw-bottom {
    grid-template-columns: minmax(0, 1fr) auto;
}

.sw-facts {
    grid-template-columns: repeat(4, minmax(0, 1fr));
}

@media (max-width: 1120px) {
    .sw-head {
        grid-template-columns: minmax(0, 1fr) auto !important;
        align-items: start;
    }

    .sw-head-actions {
        justify-content: flex-end !important;
    }

    .sw-bottom {
        grid-template-columns: minmax(0, 1fr) auto !important;
        align-items: end;
    }

    .sw-actions {
        justify-content: flex-end !important;
    }

    .sw-facts {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    }
}

@media (max-width: 860px) {
    .sw-page {
        gap: 10px;
    }

    .sw-head {
        gap: 10px;
    }

    .sw-title h2 {
        font-size: 18px;
    }

    .sw-head-actions {
        gap: 6px;
    }

    .sw-btn {
        height: 32px;
        padding: 0 9px;
        font-size: 11.5px;
    }

    .sw-metrics {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 7px;
    }

    .sw-metric {
        padding: 9px 8px;
    }

    .sw-metric span {
        font-size: 8.5px;
        letter-spacing: .035em;
    }

    .sw-metric strong {
        margin-top: 5px;
        font-size: 17px;
    }

    .sw-toolbar {
        grid-template-columns: minmax(0, .75fr) minmax(0, .9fr) minmax(0, 1.15fr) !important;
        gap: 7px;
        padding: 10px;
    }

    .sw-toolbar-title strong {
        font-size: 12px;
    }

    .sw-toolbar-title span {
        display: none;
    }

    .sw-input,
    .sw-select {
        height: 34px;
        font-size: 11.5px;
        border-radius: 7px;
    }

    .sw-input {
        padding: 0 9px;
    }

    .sw-select {
        padding: 0 25px 0 9px;
        background-position:
            calc(100% - 14px) 14px,
            calc(100% - 9px) 14px;
    }

    .sw-list {
        gap: 8px;
        padding: 9px;
    }

    .sw-ticket {
        padding: 10px;
        gap: 9px;
    }

    .sw-ticket-top {
        grid-template-columns: minmax(0, 1fr) max-content !important;
        gap: 8px;
        align-items: start;
    }

    .sw-code {
        font-size: 10.5px;
    }

    .sw-ticket h3 {
        margin-top: 3px;
        font-size: 13px;
        line-height: 1.25;
    }

    .sw-stage {
        padding: 5px 7px;
        font-size: 10px;
        max-width: 118px;
    }

    .sw-stage::before {
        width: 6px;
        height: 6px;
        flex: 0 0 6px;
    }

    .sw-progress {
        padding: 7px 6px;
        gap: 0;
    }

    .sw-progress-node i {
        width: 15px;
        height: 15px;
        font-size: 8px;
    }

    .sw-progress-node b {
        font-size: 8.5px;
    }

    .sw-progress-line {
        margin-top: 7px;
    }

    .sw-bottom {
        grid-template-columns: minmax(0, 1fr) auto !important;
        gap: 8px;
    }

    .sw-facts {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 6px;
    }

    .sw-fact {
        padding: 7px 6px;
    }

    .sw-fact span {
        font-size: 8px;
        letter-spacing: .025em;
    }

    .sw-fact strong {
        margin-top: 3px;
        font-size: 10.5px;
    }

    .sw-action {
        min-height: 32px;
        padding: 7px 9px;
        font-size: 10.5px;
    }
}

@media (max-width: 560px) {
    .sw-head {
        grid-template-columns: minmax(0, 1fr) auto !important;
    }

    .sw-title h2 {
        font-size: 16px;
    }

    .sw-head-actions {
        max-width: 54%;
        flex-wrap: wrap;
        justify-content: flex-end !important;
    }

    .sw-btn {
        width: auto !important;
        height: 29px;
        padding: 0 7px;
        font-size: 10.5px;
        border-radius: 6px;
    }

    .sw-metrics {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 5px;
    }

    .sw-metric {
        padding: 7px 5px;
    }

    .sw-metric span {
        font-size: 7.5px;
    }

    .sw-metric strong {
        font-size: 15px;
    }

    .sw-toolbar {
        grid-template-columns: minmax(0, .58fr) minmax(0, .95fr) minmax(0, 1.15fr) !important;
        gap: 5px;
        padding: 8px;
    }

    .sw-toolbar-title strong {
        font-size: 10.5px;
    }

    .sw-input,
    .sw-select {
        height: 30px;
        font-size: 10px;
        border-radius: 6px;
    }

    .sw-input {
        padding: 0 7px;
    }

    .sw-select {
        padding: 0 20px 0 7px;
        background-position:
            calc(100% - 12px) 12px,
            calc(100% - 7px) 12px;
    }

    .sw-list {
        padding: 7px;
    }

    .sw-ticket {
        padding: 8px;
    }

    .sw-ticket-top {
        grid-template-columns: minmax(0, 1fr) max-content !important;
        gap: 6px;
    }

    .sw-code {
        font-size: 9.5px;
    }

    .sw-ticket h3 {
        font-size: 12px;
        -webkit-line-clamp: 1;
    }

    .sw-stage {
        max-width: 92px;
        padding: 4px 6px;
        font-size: 9px;
        border-radius: 999px;
    }

    .sw-progress {
        padding: 6px 5px;
    }

    .sw-progress-node {
        gap: 3px;
    }

    .sw-progress-node i {
        width: 13px;
        height: 13px;
        font-size: 7px;
    }

    .sw-progress-node b {
        font-size: 7px;
    }

    .sw-progress-line {
        height: 2px;
        margin-top: 6px;
    }

    .sw-bottom {
        grid-template-columns: minmax(0, 1fr) auto !important;
        gap: 6px;
    }

    .sw-facts {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 4px;
    }

    .sw-fact {
        padding: 6px 4px;
        border-radius: 6px;
    }

    .sw-fact span {
        font-size: 7px;
    }

    .sw-fact strong {
        font-size: 9px;
    }

    .sw-actions {
        display: flex !important;
        justify-content: flex-end !important;
        flex-wrap: nowrap;
    }

    .sw-action {
        width: auto !important;
        min-height: 29px;
        padding: 6px 7px;
        font-size: 9.5px;
        border-radius: 6px;
    }
}

@media (max-width: 420px) {
    .sw-head {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr) !important;
    }

    .sw-head-actions {
        max-width: 100%;
        gap: 4px;
    }

    .sw-btn {
        padding: 0 6px;
        font-size: 9px;
    }

    .sw-toolbar {
        grid-template-columns: minmax(0, .5fr) minmax(0, 1fr) minmax(0, 1.05fr) !important;
        gap: 4px;
        padding: 7px;
    }

    .sw-toolbar-title strong {
        font-size: 9.5px;
    }

    .sw-select,
    .sw-input {
        font-size: 9.5px;
    }

    .sw-stage {
        max-width: 78px;
    }

    .sw-progress-node b {
        font-size: 6.5px;
    }

    .sw-fact span {
        display: none;
    }

    .sw-fact strong {
        margin-top: 0;
        font-size: 8.5px;
    }

    .sw-action {
        max-width: 78px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
}


/* =========================================================
   Header title + action buttons responsive alignment
   CSS only: preserves existing button IDs/classes/data hooks and JS behavior
   ========================================================= */
.sw-head {
    grid-template-columns: minmax(0, 1fr) minmax(0, auto) !important;
    align-items: center !important;
    gap: 12px !important;
    overflow: hidden;
}

.sw-title {
    min-width: 0;
    max-width: 100%;
    overflow: hidden;
}

.sw-title h2 {
    min-width: 0;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sw-head-actions {
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, auto));
    align-items: center;
    justify-content: end !important;
    gap: 8px;
    min-width: 0;
    max-width: 100%;
    flex-wrap: nowrap !important;
    overflow: hidden;
}

.sw-head-actions .sw-btn {
    width: auto !important;
    min-width: 0;
    max-width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    border-radius: 6px;
}

@media (max-width: 980px) {
    .sw-head {
        grid-template-columns: minmax(120px, .82fr) minmax(0, 1.18fr) !important;
        gap: 10px !important;
    }

    .sw-head-actions {
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
    }

    .sw-head-actions .sw-btn {
        height: 32px;
        padding: 0 8px;
        font-size: 11px;
    }
}

@media (max-width: 640px) {
    .sw-head {
        grid-template-columns: minmax(84px, .58fr) minmax(0, 1.42fr) !important;
        gap: 7px !important;
    }

    .sw-title h2 {
        font-size: 15px !important;
        line-height: 1.15;
    }

    .sw-head-actions {
        gap: 5px;
    }

    .sw-head-actions .sw-btn {
        height: 29px;
        padding: 0 6px;
        font-size: 9.5px;
        letter-spacing: -.01em;
    }
}

@media (max-width: 430px) {
    .sw-head {
        grid-template-columns: minmax(68px, .46fr) minmax(0, 1.54fr) !important;
        gap: 5px !important;
    }

    .sw-title h2 {
        font-size: 13px !important;
    }

    .sw-head-actions {
        gap: 4px;
    }

    .sw-head-actions .sw-btn {
        height: 27px;
        padding: 0 4px;
        font-size: 8.4px;
        border-radius: 5px;
    }
}

/* =========================================================
   Header button overlap fix - CSS only
   Keeps title and three actions on one professional row
   ========================================================= */
.sw-head {
    grid-template-columns: minmax(130px, 1fr) max-content !important;
    align-items: center !important;
    gap: 10px !important;
}

.sw-title {
    min-width: 0 !important;
    position: relative;
    z-index: 1;
}

.sw-title h2 {
    max-width: 100% !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}

.sw-head-actions {
    width: auto !important;
    max-width: 100% !important;
    min-width: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    flex-wrap: wrap !important;
    gap: 6px !important;
    overflow: visible !important;
}

.sw-head-actions .sw-btn {
    flex: 0 0 auto !important;
    min-width: 0 !important;
    width: auto !important;
    height: 32px !important;
    padding: 0 9px !important;
    font-size: 11.5px !important;
    border-radius: 6px !important;
    white-space: nowrap !important;
}
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
}

@media (max-width: 760px) {
    .sw-head {
        grid-template-columns: minmax(110px, 1fr) minmax(0, auto) !important;
        gap: 7px !important;
    }

    .sw-head-actions {
        max-width: 58vw !important;
        gap: 4px !important;
    }

    .sw-head-actions .sw-btn {
        height: 29px !important;
        padding: 0 6px !important;
        font-size: 9.8px !important;
        letter-spacing: -.01em !important;
    }
}

@media (max-width: 480px) {
    .sw-head {
        grid-template-columns: minmax(86px, 1fr) minmax(0, auto) !important;
        gap: 5px !important;
    }

    .sw-title h2 {
        font-size: 13px !important;
    }

    .sw-head-actions {
        max-width: 62vw !important;
        gap: 3px !important;
    }

    .sw-head-actions .sw-btn {
        height: 26px !important;
        padding: 0 4px !important;
        font-size: 8.2px !important;
        border-radius: 5px !important;
    }
}

@media (max-width: 360px) {
    .sw-head {
        grid-template-columns: minmax(74px, 1fr) minmax(0, auto) !important;
    }

    .sw-head-actions {
        max-width: 64vw !important;
    }

    .sw-head-actions .sw-btn {
        padding: 0 3px !important;
        font-size: 7.6px !important;
    }
}

</style>

<div class="sw-page">
    <div class="sw-head">
        <div class="sw-title">
            <h2>Sourcing Workspace</h2>
        </div>

        <div class="sw-head-actions">
            <button class="sw-btn primary" type="button" id="swCreateRequestBtn">Create Request</button>
            <button class="sw-btn soft" data-proc-go-page="rfq" type="button">Create RFQ</button>
            <button class="sw-btn soft" data-proc-go-page="quotations" type="button">Quotations</button>
            <?php if ($hasFinance): ?>
            <button class="sw-btn soft" data-proc-go-page="finance-handoff" type="button">Finance Handoff</button>
            <?php else: ?>
            <button class="sw-btn soft" data-proc-go-page="purchase-orders" type="button">Purchase Orders</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="sw-metrics">
        <div class="sw-metric">
            <span>Total Active</span>
            <strong><?= (int) $total; ?></strong>
        </div>
        <div class="sw-metric">
            <span>Ready for RFQ</span>
            <strong><?= (int) $readyCount; ?></strong>
        </div>
        <div class="sw-metric">
            <span>RFQ Created</span>
            <strong><?= (int) $rfqCount; ?></strong>
        </div>
        <div class="sw-metric">
            <span><?= $hasFinance ? 'Finance / PO' : 'Approval / PO'; ?></span>
            <strong><?= (int) ($financeCount + $poCount); ?></strong>
        </div>
    </div>

    <section class="sw-panel">
        <div class="sw-toolbar">
            <div class="sw-toolbar-title">
                <strong>Active Sourcing Queue</strong>
                <span>Track each request through the standard procurement stages.</span>
            </div>

            <select class="sw-select" id="swStageFilter" aria-label="Filter by sourcing stage">
                <option value="">All standard stages</option>
                <option value="ready_for_rfq">Ready for RFQ</option>
                <option value="rfq_created">RFQ Created</option>
                <option value="quotation_received">Received Quotation</option>
                <?php if ($hasFinance): ?>
                <option value="finance_handoff">Finance Handoff</option>
                <?php else: ?>
                <option value="finance_handoff">Award Approval</option>
                <?php endif; ?>
                <option value="po_created">PO Created</option>
            </select>

            <input class="sw-input" id="swSearch" placeholder="Search request ID, title, priority">
        </div>

        <?php if (empty($rows)): ?>
            <div class="sw-empty">
                <strong>No sourcing records</strong>
                <span>Create a request in Procurement, or accept an incoming Inventory request when Inventory is connected.</span>
                <div style="margin-top:12px;">
                    <button class="sw-btn primary" type="button" id="swCreateRequestBtnEmpty">Create Request</button>
                </div>
            </div>
        <?php else: ?>
            <div class="sw-list">
                <?php foreach ($rows as $r): ?>
                    <?php
                    $requestNo = isset($r['request_no']) ? $r['request_no'] : '-';
                    $title = isset($r['title']) ? $r['title'] : 'Accepted procurement request';
                    $title = function_exists('proc_professional_title') ? proc_professional_title($title) : $title;
                    $displayRequestNo = function_exists('proc_professional_request_no') ? proc_professional_request_no($requestNo) : $requestNo;
                    $status = sw_status($r);
                    $tone = sw_tone($status);
                    $step = sw_step_index($status, $hasFinance);
                    $itemCount = isset($r['item_count']) ? (int) $r['item_count'] : 0;
                    $requiredDate = isset($r['required_date']) ? $r['required_date'] : '';
                    $priority = isset($r['priority']) ? $r['priority'] : 'normal';
                    $financeStatus = isset($r['finance_status']) ? $r['finance_status'] : 'not_sent';
                    $poStatus = isset($r['po_status']) ? $r['po_status'] : 'not_started';
                    $next = sw_next_action($status, $hasFinance);

                    $searchText = strtolower(
                        $requestNo . ' ' .
                        $title . ' ' .
                        $status . ' ' .
                        $priority . ' ' .
                        $financeStatus . ' ' .
                        $poStatus
                    );

                    $node1 = $step > 1 ? 'done' : ($step == 1 ? 'current' : 'pending');
                    $node2 = $step > 2 ? 'done' : ($step == 2 ? 'current' : 'pending');
                    $node3 = $step > 3 ? 'done' : ($step == 3 ? 'current' : 'pending');
                    $node4 = $step > 4 ? 'done' : ($step == 4 ? 'current' : 'pending');
                    $node5 = $step > 5 ? 'done' : ($step == 5 ? 'current' : 'pending');

                    if ($status === 'closed') {
                        $node1 = $node2 = $node3 = $node4 = $node5 = 'done';
                    }
                    ?>
                    <article
                        class="sw-ticket"
                        data-sw-row
                        data-stage="<?= sw_safe(strtolower($status)); ?>"
                        data-search="<?= sw_safe($searchText); ?>"
                    >
                        <div class="sw-ticket-top">
                            <div>
                                <span class="sw-code"><?= sw_safe($displayRequestNo); ?></span>
                                <h3><?= sw_safe($title); ?></h3>
                            </div>

                            <span class="sw-stage <?= sw_safe($tone); ?>"><?= sw_safe(sw_stage_label($status, $hasFinance)); ?></span>
                        </div>

                        <div class="sw-progress<?= $hasFinance ? '' : ' is-four-step'; ?>" aria-label="Sourcing progress">
                            <div class="sw-progress-node <?= sw_safe($node1); ?>">
                                <i>1</i>
                                <b>Sourcing</b>
                            </div>

                            <div class="sw-progress-line <?= $step > 1 || $status === 'closed' ? 'done' : ''; ?>"></div>

                            <div class="sw-progress-node <?= sw_safe($node2); ?>">
                                <i>2</i>
                                <b>RFQ</b>
                            </div>

                            <div class="sw-progress-line <?= $step > 2 || $status === 'closed' ? 'done' : ''; ?>"></div>

                            <div class="sw-progress-node <?= sw_safe($node3); ?>">
                                <i>3</i>
                                <b>Quotations</b>
                            </div>

                            <?php if ($hasFinance): ?>
                            <div class="sw-progress-line <?= $step > 3 || $status === 'closed' ? 'done' : ''; ?>"></div>

                            <div class="sw-progress-node <?= sw_safe($node4); ?>">
                                <i>4</i>
                                <b>Finance</b>
                            </div>

                            <div class="sw-progress-line <?= $step > 4 || $status === 'closed' ? 'done' : ''; ?>"></div>

                            <div class="sw-progress-node <?= sw_safe($node5); ?>">
                                <i>5</i>
                                <b>PO</b>
                            </div>
                            <?php else: ?>
                            <div class="sw-progress-line <?= $step > 3 || $status === 'closed' ? 'done' : ''; ?>"></div>

                            <div class="sw-progress-node <?= sw_safe($node4); ?>">
                                <i>4</i>
                                <b>PO</b>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="sw-bottom">
                            <div class="sw-facts">
                                <div class="sw-fact">
                                    <span>Need By</span>
                                    <strong><?= sw_safe(sw_date($requiredDate)); ?></strong>
                                </div>

                                <div class="sw-fact">
                                    <span>Items</span>
                                    <strong><?= (int) $itemCount; ?> item<?= $itemCount === 1 ? '' : 's'; ?></strong>
                                </div>

                                <div class="sw-fact">
                                    <span>Priority</span>
                                    <strong><?= sw_safe(sw_label($priority)); ?></strong>
                                </div>

                                <div class="sw-fact">
                                    <span><?= $hasFinance ? 'Linked Status' : 'PO Status'; ?></span>
                                    <strong><?php if ($hasFinance): ?><?= sw_safe(sw_label($financeStatus)); ?> · <?php endif; ?><?= sw_safe(sw_label($poStatus)); ?></strong>
                                </div>
                            </div>

                            <div class="sw-actions">
                                <button class="sw-action primary" data-proc-go-page="<?= sw_safe($next['page']); ?>" type="button">
                                    <?= sw_safe($next['label']); ?>
                                </button>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
(function () {
    if (window.__swSourcingBound) {
        return;
    }

    window.__swSourcingBound = true;

    function normalize(value) {
        return String(value || '').toLowerCase().trim();
    }

    function applyFilters() {
        var searchEl = document.getElementById('swSearch');
        var stageEl = document.getElementById('swStageFilter');

        var query = normalize(searchEl ? searchEl.value : '');
        var stage = normalize(stageEl ? stageEl.value : '');
        var rows = document.querySelectorAll('[data-sw-row]');

        rows.forEach(function (row) {
            var rowText = normalize(row.getAttribute('data-search'));
            var rowStage = normalize(row.getAttribute('data-stage'));

            var searchMatch = !query || rowText.indexOf(query) !== -1;
            var stageMatch = !stage || rowStage === stage;

            row.style.display = searchMatch && stageMatch ? '' : 'none';
        });
    }

    document.addEventListener('input', function (event) {
        if (event.target && event.target.id === 'swSearch') {
            applyFilters();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target && event.target.id === 'swStageFilter') {
            applyFilters();
        }
    });
}());
</script>

<div class="sw-modal" id="swCreateRequestModal" style="display:none;position:fixed;inset:0;z-index:9999;align-items:center;justify-content:center;background:rgba(15,23,42,.55);padding:16px;">
    <div style="width:min(720px,100%);max-height:90vh;overflow:auto;background:#fff;border-radius:10px;border:1px solid #e2e8f0;padding:16px;">
        <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:12px;">
            <div>
                <strong style="font-size:16px;">Create sourcing request</strong>
                <div style="color:#64748b;font-size:12px;margin-top:4px;">Works for Proc-only and connected Inventory/Finance brands. Request stays in Procurement.</div>
            </div>
            <button type="button" class="sw-btn soft" id="swCreateRequestClose">Close</button>
        </div>
        <form id="swCreateRequestForm">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label style="grid-column:1/-1;font-size:12px;color:#64748b;">Title *
                    <input required name="title" class="sw-input" style="width:100%;margin-top:4px;" placeholder="e.g. Office supplies for Q3">
                </label>
                <label style="font-size:12px;color:#64748b;">Priority
                    <select name="priority" class="sw-select" style="width:100%;margin-top:4px;">
                        <option value="normal">Normal</option>
                        <option value="low">Low</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </label>
                <label style="font-size:12px;color:#64748b;">Required date
                    <input type="date" name="required_date" class="sw-input" style="width:100%;margin-top:4px;" value="<?= esc(date('Y-m-d', strtotime('+14 days')), 'attr'); ?>">
                </label>
                <label style="grid-column:1/-1;font-size:12px;color:#64748b;">Description
                    <textarea name="description" class="sw-input" rows="2" style="width:100%;margin-top:4px;" placeholder="Optional notes"></textarea>
                </label>
                <label style="font-size:12px;color:#64748b;">Warehouse / destination
                    <input name="delivery_warehouse_name" class="sw-input" style="width:100%;margin-top:4px;" value="Main Warehouse">
                </label>
                <label style="font-size:12px;color:#64748b;">Delivery address
                    <input name="delivery_address" class="sw-input" style="width:100%;margin-top:4px;">
                </label>
            </div>
            <div style="margin-top:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <strong style="font-size:13px;">Line items</strong>
                    <button type="button" class="sw-btn soft" id="swAddItemRow">Add item</button>
                </div>
                <div id="swItemRows" style="display:grid;gap:8px;margin-top:8px;"></div>
            </div>
            <div id="swCreateRequestMsg" style="display:none;margin-top:10px;font-size:12px;"></div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="sw-btn soft" id="swCreateRequestCancel">Cancel</button>
                <button type="submit" class="sw-btn primary" id="swCreateRequestSubmit">Save Request</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('swCreateRequestModal');
    var form = document.getElementById('swCreateRequestForm');
    var rows = document.getElementById('swItemRows');
    var msg = document.getElementById('swCreateRequestMsg');

    function openModal() {
        if (!modal) return;
        modal.style.display = 'flex';
        if (rows && !rows.children.length) addRow();
    }
    function closeModal() {
        if (modal) modal.style.display = 'none';
        if (msg) { msg.style.display = 'none'; msg.textContent = ''; }
    }
    function addRow() {
        if (!rows) return;
        var wrap = document.createElement('div');
        wrap.style.cssText = 'display:grid;grid-template-columns:1.4fr .6fr .5fr .7fr;gap:6px;';
        var uomOpts = ['Nos','Pcs','Kg','g','Litre','ml','Meter','cm','Box','Pack','Set','Pair','Dozen','Hour','Day','Roll','Bag','Carton'];
        var uomHtml = '<select class="sw-input" data-f="uom" aria-label="Unit">';
        uomOpts.forEach(function(u){ uomHtml += '<option value="'+u+'"'+(u==='Nos'?' selected':'')+'>'+u+'</option>'; });
        uomHtml += '</select>';
        wrap.innerHTML =
            '<input class="sw-input" data-f="item_name" placeholder="Item name *" required>' +
            '<input class="sw-input" data-f="qty" type="number" min="0.01" step="0.01" placeholder="Qty *" required value="1">' +
            uomHtml +
            '<input class="sw-input" data-f="unit_price" type="number" min="0" step="0.01" placeholder="Unit price">';
        rows.appendChild(wrap);
    }

    ['swCreateRequestBtn', 'swCreateRequestBtnEmpty'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', openModal);
    });
    ['swCreateRequestClose', 'swCreateRequestCancel'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', closeModal);
    });
    var addBtn = document.getElementById('swAddItemRow');
    if (addBtn) addBtn.addEventListener('click', addRow);

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var items = [];
            Array.prototype.forEach.call(rows.querySelectorAll(':scope > div'), function (row) {
                var name = (row.querySelector('[data-f="item_name"]') || {}).value || '';
                var qty = (row.querySelector('[data-f="qty"]') || {}).value || '';
                var uom = (row.querySelector('[data-f="uom"]') || {}).value || 'Nos';
                var price = (row.querySelector('[data-f="unit_price"]') || {}).value || '0';
                if (String(name).trim() !== '' && Number(qty) > 0) {
                    items.push({ item_name: String(name).trim(), qty: Number(qty), uom: uom || 'Nos', unit_price: Number(price || 0) });
                }
            });
            if (!items.length) {
                if (msg) { msg.style.display = 'block'; msg.style.color = '#dc2626'; msg.textContent = 'Add at least one item.'; }
                return;
            }
            var fd = new FormData(form);
            fd.set('items_json', JSON.stringify(items));
            var ctx = window.PROCUREMENT_COMPANY_CONTEXT || {};
            var auth = window.PROCUREMENT_AUTH_QUERY || {};
            Object.keys(auth).forEach(function (key) {
                if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '' && !fd.has(key)) {
                    fd.append(key, String(auth[key]));
                }
            });
            if (parseInt(ctx.brand_id || 0, 10) > 0 && !fd.has('brand_id')) {
                fd.append('brand_id', String(ctx.brand_id));
            }
            var submitBtn = document.getElementById('swCreateRequestSubmit');
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving...'; }
            var url = window.PROC_SOURCING_CREATE_URL || '';
            if (typeof window.procAuthUrl === 'function') {
                url = window.procAuthUrl(url);
            } else if (window.location && window.location.search) {
                url += (String(url).indexOf('?') >= 0 ? '&' : '?') + String(window.location.search || '').replace(/^\?/, '');
            }
            if (!url) {
                if (msg) { msg.style.display = 'block'; msg.style.color = '#dc2626'; msg.textContent = 'Create URL missing. Reload the page.'; }
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Request'; }
                return;
            }
            fetch(url, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { return r.text().then(function (t) {
                    var j;
                    try { j = JSON.parse(t); } catch (e) { throw new Error(t.substring(0, 160) || 'Invalid response'); }
                    if (!r.ok) throw new Error((j && j.message) || ('HTTP ' + r.status));
                    return j;
                }); })
                .then(function (json) {
                    if (!json || !json.success) {
                        throw new Error((json && json.message) || 'Create failed');
                    }
                    if (typeof window.procShowToast === 'function') {
                        window.procShowToast(json.message || 'Request created');
                    }
                    closeModal();
                    if (typeof loadPage === 'function') {
                        loadPage('sourcing', typeof findNav === 'function' ? findNav('sourcing') : null);
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function (err) {
                    if (msg) { msg.style.display = 'block'; msg.style.color = '#dc2626'; msg.textContent = err.message || 'Create failed'; }
                })
                .finally(function () {
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Request'; }
                });
        });
    }
})();
</script>