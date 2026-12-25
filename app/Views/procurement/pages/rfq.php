<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$sourcing = isset($sourcing_requests) && is_array($sourcing_requests) ? $sourcing_requests : array();
$vendors = isset($vendors) && is_array($vendors) ? $vendors : array();
$rfqs = isset($rfqs) && is_array($rfqs) ? $rfqs : array();

try {
    \App\Services\procurement\ProcurementVendorContactService::syncEmptyVendorEmails();
    \App\Services\procurement\ProcurementVendorContactService::repairStaleRfqVendorMailStatus();
} catch (\Throwable $e) {
}

$companySettings = isset($company_settings) && is_array($company_settings) ? $company_settings : array();
$activeBrandId = isset($companySettings['brand_id']) ? (int) $companySettings['brand_id'] : (isset($procurement_user['brand_id']) ? (int) $procurement_user['brand_id'] : 1);
$senderCompanyName = isset($companySettings['company_name']) && $companySettings['company_name'] !== '' ? $companySettings['company_name'] : '-';
$publicBaseUrl = isset($companySettings['public_base_url']) ? trim((string) $companySettings['public_base_url']) : '';
$sampleQuoteUrl = $publicBaseUrl !== '' ? rtrim($publicBaseUrl, '/') . '/procurement/quotation/public' : (function_exists('site_url') ? site_url('procurement/quotation/public') : 'procurement/quotation/public');

if (!function_exists('rfq_safe')) {
    function rfq_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }

        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rfq_label')) {
    function rfq_label($value)
    {
        if (function_exists('proc_label')) {
            return proc_label($value);
        }

        return ucwords(str_replace('_', ' ', (string) $value));
    }
}

if (!function_exists('rfq_date')) {
    function rfq_date($value)
    {
        if (empty($value)) {
            return '-';
        }

        $time = strtotime((string) $value);

        return $time ? date('d M Y', $time) : (string) $value;
    }
}

if (!function_exists('rfq_qty')) {
    function rfq_qty($value)
    {
        $num = is_numeric($value) ? (float) $value : 0;

        if (floor($num) == $num) {
            return number_format($num, 0);
        }

        return rtrim(rtrim(number_format($num, 3), '0'), '.');
    }
}

if (!function_exists('rfq_status_tone')) {
    function rfq_status_tone($status)
    {
        $status = strtolower((string) $status);

        if (in_array($status, array('sent', 'rfq_sent'), true)) {
            return 'blue';
        }

        if (in_array($status, array('completed', 'quotation_received', 'closed'), true)) {
            return 'green';
        }

        if (in_array($status, array('failed', 'email_failed', 'cancelled', 'expired'), true)) {
            return 'red';
        }

        return 'amber';
    }
}

$activeVendorCount = 0;
$totalRfqLinks = 0;
$sentMailCount = 0;
$failedMailCount = 0;

foreach ($vendors as $vendor) {
    $status = isset($vendor['status']) && $vendor['status'] !== '' ? strtolower((string) $vendor['status']) : 'active';

    if (!in_array($status, array('inactive', 'deleted', 'suspended', 'blocked'), true)) {
        $activeVendorCount++;
    }
}

foreach ($rfqs as $rfq) {
    $rfqVendors = isset($rfq['vendors']) && is_array($rfq['vendors']) ? $rfq['vendors'] : array();
    $totalRfqLinks += count($rfqVendors);

    foreach ($rfqVendors as $rv) {
        $mailStatus = strtolower((string) (isset($rv['mail_status']) ? $rv['mail_status'] : ''));

        if ($mailStatus === 'sent') {
            $sentMailCount++;
        }

        if ($mailStatus === 'failed') {
            $failedMailCount++;
        }
    }
}


// Keep sourcing requests in RFQ until a purchase order exists (multi-RFQ / split vendor OK).
$rfqPoBlockedStatuses = array(
    'po_generated', 'po_sent_to_vendor', 'po_accepted', 'po_rejected',
    'po_created', 'po_sent', 'purchase_order_created', 'completed'
);
$rfqPoBlockedPoStatuses = array(
    'generated', 'sent', 'sent_to_vendor', 'accepted', 'partially_accepted', 'closed', 'completed'
);

$rfqAvailableSourcing = array();
$rfqHiddenCompletedCount = 0;
$rfqHiddenIncompleteCount = 0;

foreach ($sourcing as $sourceRow) {
    $sourceId = isset($sourceRow['id']) ? (int) $sourceRow['id'] : 0;
    $sourceNo = isset($sourceRow['request_no']) ? strtolower(trim((string) $sourceRow['request_no'])) : '';
    $items = isset($sourceRow['items']) && is_array($sourceRow['items']) ? $sourceRow['items'] : array();
    $hasValidItem = false;
    $sourcingStatus = strtolower(trim((string) (isset($sourceRow['sourcing_status']) ? $sourceRow['sourcing_status'] : '')));
    $poStatus = strtolower(trim((string) (isset($sourceRow['po_status']) ? $sourceRow['po_status'] : '')));

    foreach ($items as $itemRow) {
        $itemId = isset($itemRow['id']) ? (int) $itemRow['id'] : 0;
        $qty = 0;

        foreach (array('procurement_qty', 'shortage_qty', 'requested_qty', 'required_qty') as $qtyKey) {
            if (isset($itemRow[$qtyKey]) && is_numeric($itemRow[$qtyKey]) && (float) $itemRow[$qtyKey] > 0) {
                $qty = (float) $itemRow[$qtyKey];
                break;
            }
        }

        if ($itemId > 0 && $qty > 0) {
            $hasValidItem = true;
            break;
        }
    }

    $hasPo = in_array($sourcingStatus, $rfqPoBlockedStatuses, true)
        || in_array($poStatus, $rfqPoBlockedPoStatuses, true)
        || (strpos($sourcingStatus, 'po_') === 0 && $sourcingStatus !== 'po_generation_ready');

    if ($hasPo) {
        $rfqHiddenCompletedCount++;
        continue;
    }

    if ($sourceId <= 0 || $sourceNo === '' || !$hasValidItem) {
        $rfqHiddenIncompleteCount++;
        continue;
    }

    $rfqAvailableSourcing[] = $sourceRow;
}
?>

<style>
    .rfq-page {
        width: min(100%, 1440px);
        max-width: 100%;
        margin: 0 auto;
        overflow: hidden;
        display: grid;
        gap: 16px;
        color: var(--text);
    }

    .rfq-page * {
        box-sizing: border-box;
    }

    .rfq-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 16px;
        align-items: start;
        padding: 10px;
        border-radius: 18px;
    }

    .rfq-title {
        min-width: 0;
    }

    .rfq-eyebrow {
        display: inline-flex;
        align-items: center;
        width: fit-content;
        min-height: 24px;
        padding: 5px 9px;
        border: 1px solid color-mix(in srgb, var(--brand) 20%, var(--line));
        border-radius: 999px;
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        color: var(--brand);
        font-size: 10.5px;
        line-height: 1;
        font-weight: 900;
        letter-spacing: .08em;
        text-transform: uppercase;
    }

    .rfq-title h2 {
        margin: 9px 0 0;
        color: var(--text);
        font-size: clamp(22px, 2.2vw, 30px);
        line-height: 1.08;
        font-weight: 750;
        letter-spacing: -.035em;
    }

    .rfq-title p {
        margin: 8px 0 0;
        max-width: 760px;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.55;
        font-weight: 560;
    }

    .rfq-head-actions {
        display: flex;
        gap: 8px;
        justify-content: flex-end;
        flex-wrap: wrap;
    }

    .rfq-btn {
        min-height: 38px;
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 9px 14px;
        background: var(--card);
        color: var(--text);
        cursor: pointer;
        font-size: 12.5px;
        line-height: 1.15;
        font-weight: 720;
        white-space: nowrap;
        transition: transform .14s ease, box-shadow .14s ease, border-color .14s ease, background .14s ease;
    }

    .rfq-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 12px 24px rgba(15, 23, 42, .08);
    }

    .rfq-btn:focus-visible,
    .rfq-mini-btn:focus-visible,
    .rfq-input:focus-visible,
    .rfq-select:focus-visible,
    .rfq-textarea:focus-visible {
        outline: none;
        border-color: color-mix(in srgb, var(--brand) 45%, var(--line));
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 13%, transparent);
    }

    .rfq-btn.primary {
        background: var(--brand);
        border-color: var(--brand);
        color: #fff;
    }

    .rfq-btn.soft {
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        border-color: color-mix(in srgb, var(--brand) 22%, var(--line));
        color: var(--brand);
    }

    .rfq-btn.ghost {
        background: transparent;
    }

    .rfq-stats {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .rfq-stat {
        position: relative;
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--card);
        padding: 13px 14px 14px;
        box-shadow: 0 10px 24px rgba(15, 23, 42, .04);
        overflow: hidden;
    }

    .rfq-stat::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 3px;
        background: color-mix(in srgb, var(--brand) 64%, transparent);
    }

    .rfq-stat span {
        display: block;
        color: var(--muted);
        font-size: 10.5px;
        line-height: 1.2;
        font-weight: 820;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .rfq-stat strong {
        display: block;
        margin-top: 8px;
        color: var(--text);
        font-size: clamp(20px, 1.8vw, 26px);
        line-height: 1;
        font-weight: 760;
    }

    .rfq-flow {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .rfq-flow-step {
        min-width: 0;
        display: grid;
        grid-template-columns: 30px minmax(0, 1fr);
        gap: 10px;
        align-items: center;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: color-mix(in srgb, var(--card) 98%, var(--bg));
        padding: 10px;
    }

    .rfq-flow-step b {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 10px;
        background: color-mix(in srgb, var(--brand) 10%, var(--card));
        border: 1px solid color-mix(in srgb, var(--brand) 21%, var(--line));
        color: var(--brand);
        font-size: 12px;
        font-weight: 850;
    }

    .rfq-flow-step strong {
        display: block;
        color: var(--text);
        font-size: 12.2px;
        line-height: 1.2;
        font-weight: 760;
    }

    .rfq-flow-step span {
        display: block;
        margin-top: 2px;
        color: var(--muted);
        font-size: 10.8px;
        line-height: 1.35;
        font-weight: 560;
    }

    .rfq-card,
    .rfq-history {
        border: 1px solid var(--line);
        border-radius: 18px;
        background: var(--card);
        box-shadow: 0 14px 34px rgba(15, 23, 42, .055);
        overflow: hidden;
    }

    .rfq-card-head,
    .rfq-history-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 12px;
        align-items: center;
        padding: 15px 16px;
        border-bottom: 1px solid var(--line);
        background: linear-gradient(180deg, color-mix(in srgb, var(--card) 96%, var(--bg)), var(--card));
    }

    .rfq-card-head strong,
    .rfq-history-head strong {
        display: block;
        color: var(--text);
        font-size: 15px;
        line-height: 1.25;
        font-weight: 780;
    }

    .rfq-card-head span,
    .rfq-history-head span {
        display: block;
        margin-top: 4px;
        color: var(--muted);
        font-size: 11.8px;
        line-height: 1.45;
        font-weight: 560;
    }

    .rfq-form {
        display: grid;
        gap: 16px;
        padding: 16px;
    }

    .rfq-section-title {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 8px;
        align-items: center;
        margin-top: 2px;
    }

    .rfq-section-title>span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 10px;
        background: color-mix(in srgb, var(--brand) 9%, var(--card));
        color: var(--brand);
        border: 1px solid color-mix(in srgb, var(--brand) 22%, var(--line));
        font-size: 12px;
        font-weight: 850;
    }

    .rfq-section-title strong {
        display: block;
        color: var(--text);
        font-size: 13.5px;
        line-height: 1.25;
        font-weight: 780;
    }

    .rfq-section-title small {
        display: block;
        margin-top: 2px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.35;
        font-weight: 560;
    }

    .rfq-form-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 190px;
        gap: 12px;
    }

    .rfq-form-grid.cols-3 {
        grid-template-columns: minmax(260px, 1fr) minmax(170px, 220px) minmax(190px, .75fr);
    }

    .rfq-field {
        min-width: 0;
    }

    .rfq-field.full {
        grid-column: 1 / -1;
    }

    .rfq-field label {
        display: block;
        margin-bottom: 6px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.2;
        font-weight: 760;
    }

    .rfq-input,
    .rfq-select,
    .rfq-textarea {
        width: 100%;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: color-mix(in srgb, var(--card) 98%, var(--bg));
        color: var(--text);
        outline: none;
        font-size: 13px;
        font-weight: 580;
        transition: border-color .14s ease, box-shadow .14s ease, background .14s ease;
    }

    .rfq-input,
    .rfq-select {
        height: 40px;
        padding: 0 12px;
    }

    .rfq-textarea {
        min-height: 92px;
        padding: 10px 12px;
        resize: vertical;
    }

    .rfq-input:focus,
    .rfq-select:focus,
    .rfq-textarea:focus {
        border-color: color-mix(in srgb, var(--brand) 42%, var(--line));
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 12%, transparent);
        background: var(--card);
    }

    .rfq-mode-top {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--text);
        font-size: 12.5px;
        font-weight: 760;
    }

    .rfq-mode small {
        color: var(--muted);
        font-size: 11.2px;
        line-height: 1.35;
        font-weight: 560;
    }

    .rfq-summary {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }

    .rfq-summary-box {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: color-mix(in srgb, var(--bg) 42%, var(--card));
        padding: 10px 11px;
    }

    .rfq-summary-box span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        line-height: 1.15;
        font-weight: 820;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .rfq-summary-box strong {
        display: block;
        margin-top: 5px;
        color: var(--text);
        font-size: 12.5px;
        line-height: 1.25;
        font-weight: 760;
        word-break: break-word;
    }

    .rfq-selection-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.08fr) minmax(320px, .92fr);
        gap: 12px;
        align-items: start;
    }

    .rfq-box {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 15px;
        background: color-mix(in srgb, var(--card) 97%, var(--bg));
        overflow: hidden;
    }

    .rfq-box-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: center;
        padding: 12px 13px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--bg) 58%, var(--card));
    }

    .rfq-box-head strong {
        display: block;
        color: var(--text);
        font-size: 13px;
        line-height: 1.2;
        font-weight: 780;
    }

    .rfq-box-head span {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: 11.2px;
        line-height: 1.35;
        font-weight: 560;
    }

    .rfq-tools {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        justify-content: flex-end;
    }

    .rfq-mini-btn {
        height: 30px;
        border: 1px solid color-mix(in srgb, var(--brand) 18%, var(--line));
        border-radius: 9px;
        background: color-mix(in srgb, var(--brand) 6%, var(--card));
        color: var(--brand);
        cursor: pointer;
        padding: 0 9px;
        font-size: 11px;
        line-height: 1;
        font-weight: 760;
    }

    .rfq-box-search {
        padding: 10px 12px 0;
    }

    .rfq-list {
        display: grid;
        gap: 9px;
        padding: 12px;
        max-height: min(420px, 52vh);
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
        scrollbar-color: color-mix(in srgb, var(--brand) 28%, transparent) transparent;
    }

    .rfq-list::-webkit-scrollbar,
    .rfq-history-list::-webkit-scrollbar {
        width: 6px;
    }

    .rfq-list::-webkit-scrollbar-track,
    .rfq-history-list::-webkit-scrollbar-track {
        background: transparent;
    }

    .rfq-list::-webkit-scrollbar-thumb,
    .rfq-history-list::-webkit-scrollbar-thumb {
        background: color-mix(in srgb, var(--brand) 28%, transparent);
        border-radius: 999px;
    }

    .rfq-list::-webkit-scrollbar-thumb:hover,
    .rfq-history-list::-webkit-scrollbar-thumb:hover {
        background: color-mix(in srgb, var(--brand) 42%, transparent);
    }

    .rfq-line {
        display: grid;
        grid-template-columns: 20px minmax(0, 1fr) auto;
        gap: 10px;
        align-items: center;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--card);
        padding: 11px 12px;
        cursor: pointer;
        transition: border-color .14s ease, box-shadow .14s ease, background .14s ease;
    }

    .rfq-line:hover,
    .rfq-line:focus-within {
        border-color: color-mix(in srgb, var(--brand) 25%, var(--line));
        box-shadow: 0 8px 18px rgba(15, 23, 42, .06);
    }

    .rfq-line input {
        width: 16px;
        height: 16px;
        accent-color: var(--brand);
    }

    .rfq-line-main {
        min-width: 0;
    }

    .rfq-line-main strong {
        display: block;
        color: var(--text);
        font-size: 13.2px;
        line-height: 1.35;
        font-weight: 760;
        word-break: break-word;
    }

    .rfq-line-main small {
        display: block;
        margin-top: 4px;
        color: var(--muted);
        font-size: 11.4px;
        line-height: 1.35;
        font-weight: 560;
        word-break: break-word;
    }

    .rfq-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: fit-content;
        max-width: 180px;
        padding: 6px 9px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        border: 1px solid color-mix(in srgb, var(--brand) 18%, var(--line));
        color: var(--brand);
        font-size: 10.8px;
        line-height: 1.15;
        font-weight: 780;
        white-space: nowrap;
    }

    .rfq-form-actions {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        flex-wrap: wrap;
        padding-top: 2px;
    }

    .rfq-message,
    .proc-message {
        display: none;
        padding: 11px 13px;
        border-radius: 12px;
        font-size: 12.5px;
        line-height: 1.35;
        font-weight: 700;
    }

    .rfq-message.show,
    .proc-message.show {
        display: block;
    }

    .rfq-message.success,
    .proc-message.success {
        background: #dcfce7;
        color: #166534;
    }

    .rfq-message.error,
    .proc-message.error {
        background: #fee2e2;
        color: #991b1b;
    }

    .rfq-message.info,
    .proc-message.info {
        background: #e0f2fe;
        color: #075985;
    }

    .rfq-empty {
        margin: 0;
        padding: 24px 16px;
        border: 1px dashed var(--line);
        border-radius: 13px;
        background: color-mix(in srgb, var(--bg) 55%, var(--card));
        text-align: center;
    }

    .rfq-empty strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        line-height: 1.2;
        font-weight: 780;
    }

    .rfq-empty span {
        display: block;
        margin-top: 6px;
        color: var(--muted);
        font-size: 12.2px;
        line-height: 1.45;
        font-weight: 560;
    }

    .rfq-history-head {
        grid-template-columns: minmax(0, 1fr) minmax(220px, 330px);
    }

    .rfq-history-list {
        display: grid;
        gap: 10px;
        padding: 13px;
        max-height: min(690px, 70vh);
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: thin;
        scrollbar-color: color-mix(in srgb, var(--brand) 28%, transparent) transparent;
    }

    .rfq-history-list .rfq-empty {
        margin: 0;
    }

    .rfq-history-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 14px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: color-mix(in srgb, var(--card) 97%, var(--bg));
        padding: 13px;
    }

    .rfq-history-row strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        line-height: 1.3;
        font-weight: 780;
    }

    .rfq-history-row small {
        display: block;
        margin-top: 5px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.45;
        font-weight: 560;
    }

    .rfq-status {
        width: fit-content;
        height: fit-content;
        align-items: center;
        gap: 6px;
        padding: 6px 9px;
        border-radius: 999px;
        font-size: 11px;
        line-height: 1.15;
        font-weight: 780;
        white-space: nowrap;
    }

    .rfq-status::before {
        content: "";
        width: 7px;
        height: 7px;
        border-radius: 999px;
        background: currentColor;
    }

    .rfq-status.blue {
        color: #1d4ed8;
        background: color-mix(in srgb, #2563eb 8%, var(--card));
        border: 1px solid color-mix(in srgb, #2563eb 24%, var(--line));
    }

    .rfq-status.green {
        color: #15803d;
        background: color-mix(in srgb, #16a34a 8%, var(--card));
        border: 1px solid color-mix(in srgb, #16a34a 24%, var(--line));
    }

    .rfq-status.red {
        color: #dc2626;
        background: color-mix(in srgb, #dc2626 8%, var(--card));
        border: 1px solid color-mix(in srgb, #dc2626 24%, var(--line));
    }

    .rfq-status.amber {
        color: #b45309;
        background: color-mix(in srgb, #f59e0b 9%, var(--card));
        border: 1px solid color-mix(in srgb, #f59e0b 28%, var(--line));
    }

    .rfq-vendor-links {
        display: grid;
        gap: 7px;
        margin-top: 10px;
    }

    .rfq-vendor-link {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.4;
        border-top: 1px solid color-mix(in srgb, var(--line) 70%, transparent);
        padding-top: 8px;
    }

    .rfq-vendor-link:first-child {
        border-top: 0;
        padding-top: 0;
    }

    .rfq-vendor-link b {
        color: var(--text);
        font-size: 12px;
        font-weight: 780;
    }

    .rfq-vendor-link a {
        color: var(--brand);
        font-weight: 780;
        text-decoration: none;
    }

    .rfq-mail-sent {
        color: #15803d;
        font-weight: 780;
    }

    .rfq-mail-failed {
        color: #dc2626;
        font-weight: 780;
    }

    .rfq-mail-pending {
        color: #b45309;
        font-weight: 780;
    }

    .rfq-resend-mail-btn {
        border: 1px solid var(--line, #e2e8f0);
        background: #fff;
        color: var(--text, #0f172a);
        border-radius: 6px;
        min-height: 28px;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 650;
        cursor: pointer;
    }

    .rfq-resend-mail-btn:hover {
        background: #f8fafc;
    }


    .rfq-link-console {
        border: 1px solid var(--line);
        border-radius: 18px;
        background: color-mix(in srgb, var(--card) 97%, var(--bg));
        padding: 14px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 330px;
        gap: 14px;
        align-items: stretch;
    }

    .rfq-link-console h3 {
        margin: 0;
        color: var(--text);
        font-size: 15px;
        line-height: 1.25;
        font-weight: 950;
        letter-spacing: -.015em;
    }

    .rfq-link-console p {
        margin: 6px 0 0;
        color: var(--muted);
        font-size: 12.3px;
        line-height: 1.55;
        font-weight: 650;
    }

    .rfq-link-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 9px;
        margin-top: 12px;
    }

    .rfq-link-mini {
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--card);
        padding: 10px;
        min-width: 0;
    }

    .rfq-link-mini span {
        display: block;
        color: var(--muted);
        font-size: 10.3px;
        line-height: 1.2;
        font-weight: 950;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .rfq-link-mini strong {
        display: block;
        margin-top: 5px;
        color: var(--text);
        font-size: 12.5px;
        line-height: 1.35;
        font-weight: 950;
        word-break: break-word;
    }

    .rfq-link-url {
        margin-top: 10px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: var(--card);
        color: var(--text);
        padding: 10px;
        font-size: 11.8px;
        line-height: 1.5;
        font-weight: 750;
        word-break: break-all;
    }

    .rfq-email-preview {
        border: 1px solid var(--line);
        border-radius: 16px;
        background: var(--card);
        padding: 12px;
        display: grid;
        gap: 9px;
    }

    .rfq-email-preview strong {
        color: var(--text);
        font-size: 13px;
        line-height: 1.35;
        font-weight: 950;
    }

    .rfq-email-preview small {
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.45;
        font-weight: 650;
    }

    .rfq-recipient-list {
        display: grid;
        gap: 7px;
        max-height: 150px;
        overflow: auto;
    }

    .rfq-recipient {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 8px 9px;
        background: color-mix(in srgb, var(--card) 98%, var(--bg));
    }

    .rfq-recipient b {
        display: block;
        color: var(--text);
        font-size: 12px;
        font-weight: 950;
    }

    .rfq-recipient span {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: 11px;
        font-weight: 700;
    }





    .rfq-title h2+.rfq-title-sub {
        margin-top: 7px;
    }

    .rfq-title-sub {
        max-width: 820px;
    }

    .rfq-stat small {
        display: block;
        margin-top: 7px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.35;
        font-weight: 600;
    }

    .rfq-card-head-meta,
    .rfq-inline-meta {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        align-items: center;
        margin-top: 8px;
    }

    .rfq-meta-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        width: fit-content;
        border: 1px solid color-mix(in srgb, var(--brand) 18%, var(--line));
        border-radius: 999px;
        background: color-mix(in srgb, var(--brand) 6%, var(--card));
        color: var(--brand);
        padding: 5px 8px;
        font-size: 10.8px;
        line-height: 1;
        font-weight: 780;
    }

    .rfq-entity-card {
        display: grid;
        gap: 12px;
    }

    .rfq-source-option-note {
        color: var(--muted);
        font-size: 11.4px;
        line-height: 1.4;
        font-weight: 600;
        margin-top: 7px;
    }

    .rfq-selection-label {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
    }

    .rfq-selection-label span {
        color: var(--muted);
        font-size: 11.2px;
        font-weight: 700;
        line-height: 1.25;
    }

    .rfq-search-field {
        display: grid;
        gap: 6px;
    }

    .rfq-search-field label {
        color: var(--muted);
        font-size: 11.2px;
        font-weight: 760;
        line-height: 1.2;
    }

    .rfq-line-main small.rfq-line-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }

    .rfq-line-meta em {
        font-style: normal;
        color: var(--muted);
    }

    .rfq-dot {
        width: 3px;
        height: 3px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--muted) 62%, transparent);
    }

    .rfq-link-console {
        grid-template-columns: minmax(0, 1fr) minmax(280px, 360px);
    }

    .rfq-link-url {
        display: grid;
        gap: 4px;
    }

    .rfq-link-url span {
        color: var(--muted);
        font-size: 10.3px;
        line-height: 1.2;
        font-weight: 850;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .rfq-link-url code {
        color: var(--text);
        font-family: inherit;
        font-size: 11.8px;
        line-height: 1.45;
        font-weight: 750;
        word-break: break-all;
    }

    .rfq-history-row {
        align-items: start;
    }

    .rfq-history-main {
        display: grid;
        gap: 10px;
        min-width: 0;
    }

    .rfq-history-title {
        display: grid;
        gap: 4px;
        min-width: 0;
    }

    .rfq-history-meta {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 8px;
    }

    .rfq-history-meta span {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 11px;
        background: var(--card);
        padding: 8px 9px;
    }

    .rfq-history-meta b,
    .rfq-history-meta em {
        display: block;
        min-width: 0;
        line-height: 1.25;
        word-break: break-word;
    }

    .rfq-history-meta b {
        color: var(--muted);
        font-size: 10px;
        font-weight: 850;
        letter-spacing: .05em;
        text-transform: uppercase;
    }

    .rfq-history-meta em {
        margin-top: 4px;
        color: var(--text);
        font-size: 12px;
        font-style: normal;
        font-weight: 750;
    }

    .rfq-vendor-links {
        border-top: 1px solid color-mix(in srgb, var(--line) 78%, transparent);
        padding-top: 10px;
    }

    .rfq-vendor-link {
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--card);
        padding: 9px 10px;
    }

    .rfq-vendor-link:first-child {
        border-top: 1px solid var(--line);
        padding-top: 9px;
    }

    .rfq-vendor-link .rfq-vendor-name {
        min-width: 170px;
    }

    .rfq-note-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 12px;
    }

    @media (max-width: 980px) {

        .rfq-history-meta,
        .rfq-note-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 1180px) {

        .rfq-selection-grid,
        .rfq-form-grid.cols-3,
        .rfq-submit-mode {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 980px) {

        .rfq-head,
        .rfq-card-head,
        .rfq-history-head,
        .rfq-history-row {
            grid-template-columns: 1fr;
        }

        .rfq-head-actions,
        .rfq-tools,
        .rfq-form-actions {
            justify-content: flex-start;
        }

        .rfq-stats,
        .rfq-flow,
        .rfq-summary,
        .rfq-link-console,
        .rfq-link-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .rfq-form-grid {
            grid-template-columns: 1fr;
        }

        .rfq-field.full {
            grid-column: auto;
        }

        .rfq-history-head .rfq-input {
            max-width: 100%;
        }
    }

    @media (max-width: 640px) {
        .rfq-page {
            gap: 12px;
        }

        .rfq-head,
        .rfq-card,
        .rfq-history {
            border-radius: 14px;
        }

        .rfq-head,
        .rfq-form,
        .rfq-card-head,
        .rfq-history-head {
            padding: 13px;
        }

        .rfq-stats,
        .rfq-flow,
        .rfq-summary,
        .rfq-link-console,
        .rfq-link-grid {
            grid-template-columns: 1fr;
        }

        .rfq-btn,
        .rfq-mini-btn {
            width: 100%;
        }

        .rfq-head-actions,
        .rfq-tools,
        .rfq-form-actions {
            display: grid;
            grid-template-columns: 1fr;
        }

        .rfq-box-head {
            grid-template-columns: 1fr;
        }

        .rfq-list {
            max-height: 340px;
        }

        .rfq-line {
            grid-template-columns: 20px minmax(0, 1fr);
            align-items: start;
        }

        .rfq-chip {
            grid-column: 2;
            justify-self: start;
        }
    }


    /* Safe professional/responsive overrides: UI polish only, no handler/ID changes */
    .rfq-page {
        gap: 10px;
        min-width: 0;
        overflow-x: hidden;
    }

    .rfq-head {
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 10px;
        padding: 2px 2px 6px;
        border-radius: 8px;
        background: transparent;
        border: 0;
        box-shadow: none;
    }

    .rfq-title h2 {
        margin: 0;
        font-size: clamp(20px, 1.65vw, 24px);
        line-height: 1.15;
        font-weight: 650;
        letter-spacing: -.02em;
    }

    .rfq-title p,
    .rfq-title-sub {
        max-width: 680px;
        font-size: 12px;
        line-height: 1.45;
        font-weight: 500;
    }

    .rfq-head-actions {
        min-width: 0;
        flex-wrap: nowrap;
        align-items: center;
    }

    .rfq-btn {
        min-height: 34px;
        border-radius: 6px;
        padding: 8px 11px;
        font-size: 12px;
        font-weight: 600;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .rfq-btn:hover {
        transform: none;
        box-shadow: 0 6px 14px rgba(15, 23, 42, .055);
    }

    .rfq-card,
    .rfq-history,
    .rfq-box,
    .rfq-history-row,
    .rfq-summary-box,
    .rfq-line,
    .rfq-link-mini,
    .rfq-recipient,
    .rfq-vendor-link {
        border-radius: 8px;
    }

    .rfq-card,
    .rfq-history {
        box-shadow: 0 8px 24px rgba(15, 23, 42, .04);
    }

    .rfq-card-head,
    .rfq-history-head,
    .rfq-box-head {
        padding: 12px 14px;
        background: var(--card);
    }

    .rfq-card-head strong,
    .rfq-history-head strong {
        font-size: 14px;
        font-weight: 650;
    }

    .rfq-card-head span,
    .rfq-history-head span,
    .rfq-box-head span {
        font-size: 11.4px;
        font-weight: 500;
    }

    .rfq-form {
        gap: 12px;
        padding: 14px;
    }

    .rfq-section-title {
        grid-template-columns: minmax(0, 1fr);
        gap: 8px;
    }

    .rfq-section-title>span {
        width: 26px;
        height: 26px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
    }

    .rfq-section-title strong,
    .rfq-box-head strong,
    .rfq-line-main strong {
        font-weight: 650;
    }

    .rfq-section-title small,
    .rfq-line-main small,
    .rfq-source-option-note {
        font-weight: 500;
    }

    .rfq-input,
    .rfq-select,
    .rfq-textarea {
        border-radius: 6px;
        font-size: 12.5px;
        font-weight: 500;
        background: var(--card);
    }

    .rfq-input,
    .rfq-select {
        height: 36px;
        padding: 0 10px;
    }

    .rfq-textarea {
        min-height: 82px;
        padding: 9px 10px;
    }

    .rfq-form-grid {
        gap: 10px;
    }

    .rfq-form-grid.cols-3 {
        grid-template-columns: minmax(190px, 1fr) minmax(128px, .45fr) minmax(170px, .75fr);
    }

    .rfq-summary {
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px;
    }

    .rfq-summary-box {
        padding: 9px 10px;
    }

    .rfq-selection-grid {
        grid-template-columns: minmax(0, 1fr) minmax(280px, .88fr);
        gap: 10px;
    }

    .rfq-list {
        gap: 8px;
        padding: 10px;
        max-height: min(390px, 52vh);
    }

    .rfq-line {
        grid-template-columns: 18px minmax(0, 1fr) auto;
        gap: 8px;
        padding: 9px 10px;
    }

    .rfq-line input {
        width: 15px;
        height: 15px;
    }

    .rfq-chip,
    .rfq-meta-pill,
    .rfq-status {
        max-width: 150px;
        padding: 5px 8px;
        font-size: 10.5px;
        font-weight: 650;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .rfq-mini-btn {
        height: 28px;
        border-radius: 6px;
        padding: 0 8px;
        font-size: 10.8px;
        font-weight: 650;
    }

    .rfq-form-actions,
    .rfq-tools {
        gap: 7px;
    }

    .rfq-history-head {
        grid-template-columns: minmax(0, 1fr) minmax(190px, 300px);
    }

    .rfq-history-list {
        gap: 8px;
        padding: 10px;
    }

    .rfq-history-row {
        gap: 10px;
        padding: 11px;
    }

    .rfq-history-meta {
        gap: 7px;
    }

    .rfq-vendor-link .rfq-vendor-name {
        min-width: 130px;
    }

    @media (max-width: 1180px) {
        .rfq-form-grid.cols-3 {
            grid-template-columns: minmax(180px, 1fr) minmax(126px, .45fr) minmax(160px, .7fr);
        }

        .rfq-selection-grid {
            grid-template-columns: minmax(0, 1fr) minmax(260px, .9fr);
        }
    }

    @media (max-width: 980px) {
        .rfq-head {
            grid-template-columns: minmax(0, 1fr) auto;
        }

        .rfq-card-head,
        .rfq-history-row {
            grid-template-columns: minmax(0, 1fr) auto;
        }

        .rfq-history-head {
            grid-template-columns: minmax(0, 1fr) minmax(170px, 260px);
        }

        .rfq-head-actions,
        .rfq-tools,
        .rfq-form-actions {
            justify-content: flex-end;
        }

        .rfq-stats,
        .rfq-flow,
        .rfq-summary,
        .rfq-link-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .rfq-link-console {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 820px) {
        .rfq-selection-grid {
            grid-template-columns: 1fr;
        }

        .rfq-form-grid.cols-3 {
            grid-template-columns: minmax(0, 1fr) minmax(130px, 160px);
        }

        .rfq-form-grid.cols-3 .rfq-field:first-child {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 640px) {
        .rfq-page {
            gap: 10px;
        }

        .rfq-head,
        .rfq-card,
        .rfq-history {
            border-radius: 8px;
        }

        .rfq-head,
        .rfq-card-head,
        .rfq-history-head,
        .rfq-form {
            padding: 10px;
        }

        .rfq-title h2 {
            font-size: 18px;
        }

        .rfq-btn,
        .rfq-mini-btn {
            width: auto;
        }

        .rfq-head-actions,
        .rfq-tools,
        .rfq-form-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-start;
        }

        .rfq-head-actions .rfq-btn {
            min-height: 30px;
            padding: 7px 8px;
            font-size: 10.8px;
        }

        .rfq-summary,
        .rfq-history-meta,
        .rfq-note-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .rfq-box-head {
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 8px;
        }

        .rfq-list {
            max-height: 330px;
        }

        .rfq-line {
            grid-template-columns: 18px minmax(0, 1fr) auto;
            align-items: center;
        }

        .rfq-chip {
            grid-column: auto;
            justify-self: end;
            max-width: 112px;
        }
    }

    @media (max-width: 520px) {
        .rfq-head {
            grid-template-columns: 1fr;
        }

        .rfq-form-grid.cols-3,
        .rfq-summary,
        .rfq-history-head,
        .rfq-history-meta,
        .rfq-note-grid {
            grid-template-columns: 1fr;
        }

        .rfq-card-head,
        .rfq-history-row,
        .rfq-box-head {
            grid-template-columns: 1fr;
        }

        .rfq-line {
            grid-template-columns: 18px minmax(0, 1fr);
            align-items: start;
        }

        .rfq-chip {
            grid-column: 2;
            justify-self: start;
            max-width: 100%;
        }
    }


    /* Request-dependent RFQ sections stay hidden until a sourcing request is selected. */
    [data-rfq-requires-request][hidden] {
        display: none;
    }
</style>

<script>
    window.PROC_RFQ_CREATE_URL = <?= json_encode(function_exists('site_url') ? site_url('procurement/rfq/create') : 'procurement/rfq/create'); ?>;
</script>

<div class="rfq-page">
    <header class="rfq-head">
        <div class="rfq-title">

            <h2>RFQ Management</h2>
        </div>
        <div class="rfq-head-actions">
            <button class="rfq-btn soft" type="button" data-proc-go-page="sourcing">Sourcing Workspace</button>
            <button class="rfq-btn soft" type="button" data-proc-go-page="vendors">Vendor Directory</button>
        </div>
    </header>


    <section class="rfq-card">
        <header class="rfq-card-head">
            <div>
                <strong>Create RFQ</strong>
            </div>
        </header>

        <form class="rfq-form" data-proc-rfq-form>
            <div class="rfq-section-title">
                <div><strong>Request Scope</strong><small>Source request, due date and RFQ title.</small></div>
            </div>

            <div class="rfq-form-grid cols-3">
                <div class="rfq-field">
                    <label for="rfqSourcingSelect">Sourcing Request *</label>
                    <select class="rfq-select" name="sourcing_request_id" id="rfqSourcingSelect" required>
                        <option value="">Select request</option>

                        <?php foreach ($rfqAvailableSourcing as $s): ?>
                            <?php
                            $sId = isset($s['id']) ? (int) $s['id'] : 0;
                            $sNo = isset($s['request_no']) ? $s['request_no'] : '-';
                            $sTitle = isset($s['title']) && $s['title'] !== '' ? $s['title'] : '-';
                            $sPriority = isset($s['priority']) && $s['priority'] !== '' ? $s['priority'] : '-';
                            $sRequired = isset($s['required_date']) ? $s['required_date'] : '';
                            ?>
                            <option value="<?= $sId; ?>" data-request-no="<?= rfq_safe($sNo); ?>" data-title="<?= rfq_safe($sTitle); ?>" data-priority="<?= rfq_safe(rfq_label($sPriority)); ?>" data-required="<?= rfq_safe(rfq_date($sRequired)); ?>">
                                <?= rfq_safe($sNo . ' · ' . $sTitle); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if (empty($rfqAvailableSourcing)): ?>
                            <option value="" disabled>No RFQ-ready sourcing requests available</option>
                        <?php endif; ?>
                    </select>
                    <div class="rfq-source-option-note">Completed RFQs and incomplete sourcing requests are hidden from this list.</div>
                </div>

                <div class="rfq-field">
                    <label for="rfqDueDate">Quotation Due Date</label>
                    <input class="rfq-input" type="date" name="due_date" id="rfqDueDate">
                </div>

                <div class="rfq-field">
                    <label for="rfqTitle">RFQ Title</label>
                    <input class="rfq-input" name="rfq_title" id="rfqTitle">
                </div>
            </div>

            <input type="hidden" name="submission_mode" value="digital_form">

            <div class="rfq-summary" aria-label="Selected request preview" data-rfq-requires-request hidden>
                <div class="rfq-summary-box"><span>Request No</span><strong id="rfqPreviewNo">-</strong></div>
                <div class="rfq-summary-box"><span>Priority</span><strong id="rfqPreviewPriority">-</strong></div>
                <div class="rfq-summary-box"><span>Need By</span><strong id="rfqPreviewRequired">-</strong></div>
                <div class="rfq-summary-box"><span>Selection</span><strong><span id="rfqPreviewItems">0</span> items · <span id="rfqPreviewVendors">0</span> vendors</strong></div>
            </div>

            <div class="rfq-section-title" data-rfq-requires-request hidden>
                <div><strong>Items & Vendors</strong><small>Material lines and vendor recipients.</small></div>
            </div>

            <div class="rfq-selection-grid" data-rfq-requires-request hidden>
                <section class="rfq-box">
                    <div class="rfq-box-head">
                        <div><strong>Request Items</strong><span>Selected request item lines.</span></div>
                        <div class="rfq-tools">
                            <button class="rfq-mini-btn" type="button" data-rfq-select-items="all">Select All</button>
                            <button class="rfq-mini-btn" type="button" data-rfq-select-items="none">Clear</button>
                        </div>
                    </div>

                    <div class="rfq-list" id="rfqItemList">
                        <?php foreach ($rfqAvailableSourcing as $s): ?>
                            <?php
                            $sourceId = isset($s['id']) ? (int) $s['id'] : 0;
                            $items = isset($s['items']) && is_array($s['items']) ? $s['items'] : array();
                            ?>

                            <div class="rfq-source-items" data-source-items="<?= $sourceId; ?>" style="display:none;">
                                <?php if (empty($items)): ?>
                                    <div class="rfq-empty"><strong>No item lines</strong><span>The selected request has no visible item lines.</span></div>
                                <?php else: ?>
                                    <?php foreach ($items as $it): ?>
                                        <?php
                                        $itemId = isset($it['id']) ? (int) $it['id'] : 0;
                                        $qty = 0;

                                        foreach (array('procurement_qty', 'shortage_qty', 'requested_qty', 'required_qty') as $qKey) {
                                            if (isset($it[$qKey]) && is_numeric($it[$qKey]) && (float) $it[$qKey] > 0) {
                                                $qty = (float) $it[$qKey];
                                                break;
                                            }
                                        }

                                        $uom = isset($it['uom']) && $it['uom'] !== '' ? $it['uom'] : (isset($it['unit_name']) && $it['unit_name'] !== '' ? $it['unit_name'] : 'Nos');
                                        $itemName = isset($it['item_name']) && $it['item_name'] !== '' ? $it['item_name'] : '-';
                                        $itemCode = isset($it['item_code']) ? trim((string) $it['item_code']) : '';
                                        $desc = isset($it['item_description']) ? trim((string) $it['item_description']) : '';
                                        ?>

                                        <label class="rfq-line rfq-item-line">
                                            <input type="checkbox" name="item_ids[]" value="<?= $itemId; ?>" checked disabled>
                                            <span class="rfq-line-main">
                                                <strong><?= rfq_safe($itemName); ?></strong>
                                                <?php if ($itemCode !== '' || $desc !== ''): ?>
                                                    <small class="rfq-line-meta"><?php if ($itemCode !== ''): ?><em><?= rfq_safe($itemCode); ?></em><?php endif; ?><?php if ($itemCode !== '' && $desc !== ''): ?><i class="rfq-dot"></i><?php endif; ?><?php if ($desc !== ''): ?><em><?= rfq_safe($desc); ?></em><?php endif; ?></small>
                                                <?php endif; ?>
                                            </span>
                                            <span class="rfq-chip"><?= rfq_safe(rfq_qty($qty)); ?> <?= rfq_safe($uom); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="rfq-empty" id="rfqItemEmpty"><strong>Select an RFQ-ready request</strong><span>Completed RFQs and incomplete sourcing requests are not shown here.</span></div>
                    </div>
                </section>

                <section class="rfq-box">
                    <div class="rfq-box-head">
                        <div><strong>Vendors</strong><span>Eligible RFQ recipients.</span></div>
                        <div class="rfq-tools">
                            <button class="rfq-mini-btn" type="button" data-rfq-select-vendors="all">Select All</button>
                            <button class="rfq-mini-btn" type="button" data-rfq-select-vendors="none">Clear</button>
                        </div>
                    </div>

                    <div class="rfq-box-search">
                        <div class="rfq-search-field">
                            <label for="rfqVendorSearch">Vendor Search</label>
                            <input class="rfq-input" id="rfqVendorSearch" autocomplete="off">
                        </div>
                    </div>

                    <div class="rfq-list">
                        <?php if (empty($vendors)): ?>
                            <div class="rfq-empty"><strong>No vendors found</strong><span>Add vendors first, then create RFQ.</span></div>
                        <?php else: ?>
                            <?php foreach ($vendors as $v): ?>
                                <?php
                                $vendorStatus = isset($v['status']) && $v['status'] !== '' ? strtolower((string) $v['status']) : 'active';

                                if (in_array($vendorStatus, array('deleted', 'inactive', 'suspended', 'blocked'), true)) {
                                    continue;
                                }

                                $vendorId = isset($v['id']) ? (int) $v['id'] : 0;
                                $vendorName = isset($v['vendor_name']) && $v['vendor_name'] !== '' ? $v['vendor_name'] : '-';
                                $vendorEmail = isset($v['email']) ? $v['email'] : '';
                                $vendorPhone = isset($v['phone']) ? $v['phone'] : '';
                                $vendorGstin = isset($v['gstin']) ? trim((string) $v['gstin']) : '';
                                $vendorTag = isset($v['vendor_tag_uid']) ? trim((string) $v['vendor_tag_uid']) : '';
                                $vendorPayment = isset($v['payment_terms']) ? trim((string) $v['payment_terms']) : '';
                                $rating = isset($v['overall_rating']) ? $v['overall_rating'] : (isset($v['rating']) ? $v['rating'] : '');
                                $vendorSearch = strtolower($vendorName . ' ' . $vendorEmail . ' ' . $vendorPhone . ' ' . $vendorGstin . ' ' . $vendorTag);
                                ?>

                                <label class="rfq-line rfq-vendor-line" data-vendor-search="<?= rfq_safe($vendorSearch); ?>" data-vendor-name="<?= rfq_safe($vendorName); ?>" data-vendor-email="<?= rfq_safe($vendorEmail); ?>">
                                    <input type="checkbox" name="vendor_ids[]" value="<?= $vendorId; ?>">
                                    <span class="rfq-line-main">
                                        <strong><?= rfq_safe($vendorName); ?></strong>
                                        <small class="rfq-line-meta">
                                            <em><?= rfq_safe($vendorEmail !== '' ? $vendorEmail : '-'); ?></em>
                                            <?= $vendorPhone !== '' ? '<i class="rfq-dot"></i><em>' . rfq_safe($vendorPhone) . '</em>' : ''; ?>
                                            <?= $vendorGstin !== '' ? '<i class="rfq-dot"></i><em>GSTIN ' . rfq_safe($vendorGstin) . '</em>' : ''; ?>
                                            <?= $vendorPayment !== '' ? '<i class="rfq-dot"></i><em>' . rfq_safe($vendorPayment) . '</em>' : ''; ?>
                                        </small>
                                    </span>
                                    <?php if ($vendorTag !== ''): ?>
                                        <span class="rfq-chip">Tag <?= rfq_safe($vendorTag); ?></span>
                                    <?php endif; ?>
                                    <?php if ($rating !== '' && $rating !== '-'): ?>
                                        <span class="rfq-chip">Rating <?= rfq_safe($rating); ?></span>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            

            <div class="rfq-note-grid" data-rfq-requires-request hidden>
                <div class="rfq-field">
                    <label for="rfqTerms">Commercial Terms</label>
                    <textarea class="rfq-textarea" name="terms" id="rfqTerms"></textarea>
                </div>

                <div class="rfq-field">
                    <label for="rfqEmailNote">Email Note</label>
                    <textarea class="rfq-textarea" name="email_note" id="rfqEmailNote"></textarea>
                </div>
            </div>

            <div class="proc-message rfq-message" data-form-msg></div>

            <div class="rfq-form-actions" data-rfq-requires-request hidden>
                <button class="rfq-btn soft" type="button" data-proc-go-page="vendors">Manage Vendors</button>
                <button class="rfq-btn primary" type="submit">Generate & Send Quote Link</button>
            </div>
        </form>
    </section>

    <section class="rfq-history">
        <header class="rfq-history-head">
            <div>
                <strong>Sent RFQs</strong>
                <span>Original request ID, RFQ document reference, vendor status and response status.</span>
            </div>
            <div class="rfq-search-field">
                <label for="rfqHistorySearch">RFQ Search</label>
                <input class="rfq-input" id="rfqHistorySearch" autocomplete="off">
            </div>
        </header>

        <div class="rfq-history-list">
            <?php if (empty($rfqs)): ?>
                <div class="rfq-empty"><strong>No RFQs sent yet</strong><span>Created RFQs will appear here after submission.</span></div>
            <?php else: ?>
                <?php foreach ($rfqs as $r): ?>
                    <?php
                    $rfqVendors = isset($r['vendors']) && is_array($r['vendors']) ? $r['vendors'] : array();
                    $rfqNo = isset($r['rfq_no']) ? $r['rfq_no'] : '-';
                    $requestNo = isset($r['request_no']) ? $r['request_no'] : '-';
                    $title = isset($r['rfq_title']) && $r['rfq_title'] !== '' ? $r['rfq_title'] : (isset($r['sourcing_title']) ? $r['sourcing_title'] : '');
                    $status = isset($r['rfq_status']) ? $r['rfq_status'] : 'pending';
                    $tone = rfq_status_tone($status);
                    $dueDate = isset($r['due_date']) ? $r['due_date'] : '';

                    $searchText = strtolower($rfqNo . ' ' . $requestNo . ' ' . $title . ' ' . $status);

                    foreach ($rfqVendors as $rvSearch) {
                        $searchText .= ' ' . strtolower(
                            (isset($rvSearch['vendor_name']) ? $rvSearch['vendor_name'] : '') . ' ' .
                                (isset($rvSearch['mail_status']) ? $rvSearch['mail_status'] : '') . ' ' .
                                (isset($rvSearch['response_status']) ? $rvSearch['response_status'] : '')
                        );
                    }
                    ?>

                    <article class="rfq-history-row" data-rfq-history-row data-search="<?= rfq_safe($searchText); ?>">
                        <div class="rfq-history-main">
                            <div class="rfq-history-title">
                                <strong><?= rfq_safe($requestNo); ?> · <?= rfq_safe($title); ?></strong>
                            </div>

                            <div class="rfq-history-meta">
                                <span><b>RFQ Document</b><em><?= rfq_safe($rfqNo); ?></em></span>
                                <span><b>Vendors</b><em><?= (int) count($rfqVendors); ?></em></span>
                                <span><b>Due</b><em><?= rfq_safe(rfq_date($dueDate)); ?></em></span>
                            </div>

                            <div class="rfq-vendor-links">
                                <?php foreach ($rfqVendors as $rv): ?>
                                    <?php
                                    $mailStatus = strtolower((string) (isset($rv['mail_status']) ? $rv['mail_status'] : 'pending'));
                                    $responseStatus = strtolower((string) (isset($rv['response_status']) ? $rv['response_status'] : 'waiting'));
                                    $mailClass = $mailStatus === 'sent' ? 'rfq-mail-sent' : ($mailStatus === 'failed' ? 'rfq-mail-failed' : 'rfq-mail-pending');
                                    ?>

                                    <div class="rfq-vendor-link">
                                        <b class="rfq-vendor-name"><?= rfq_safe(isset($rv['vendor_name']) && $rv['vendor_name'] !== '' ? $rv['vendor_name'] : '-'); ?></b>

                                        <?php if (!empty($rv['public_url'])): ?>
                                            <a href="<?= rfq_safe($rv['public_url']); ?>" target="_blank" rel="noopener">Open Form</a>
                                        <?php endif; ?>

                                        <span class="<?= rfq_safe($mailClass); ?>">Mail: <?= rfq_safe(rfq_label($mailStatus)); ?></span>
                                        <span>Response: <?= rfq_safe(rfq_label($responseStatus)); ?></span>

                                        <?php if ($mailStatus === 'failed' && !empty($rv['mail_error'])): ?>
                                            <span title="<?= rfq_safe($rv['mail_error']); ?>">Error saved</span>
                                        <?php endif; ?>

                                        <?php if (in_array($mailStatus, array('failed', 'pending'), true) && !empty($rv['id'])): ?>
                                            <button class="rfq-resend-mail-btn" type="button" data-rfq-vendor-id="<?= (int) (!empty($rv['rfq_vendor_id']) ? $rv['rfq_vendor_id'] : $rv['id']); ?>">Resend RFQ Email</button>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <span class="rfq-status <?= rfq_safe($tone); ?>"><?= rfq_safe(rfq_label($status)); ?></span>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
    (function() {
        function qsa(selector, root) {
            return Array.prototype.slice.call((root || document).querySelectorAll(selector));
        }

        function qs(selector, root) {
            return (root || document).querySelector(selector);
        }

        function setText(id, value) {
            var el = document.getElementById(id);

            if (el) {
                el.textContent = value || '-';
            }
        }

        function toggleRequestSections(hasRequest) {
            qsa('[data-rfq-requires-request]').forEach(function(section) {
                section.hidden = !hasRequest;
                section.style.display = hasRequest ? '' : 'none';
            });
        }

        function activeItemGroup() {
            var select = document.getElementById('rfqSourcingSelect');
            var selected = select ? String(select.value || '') : '';

            if (selected === '') {
                return null;
            }

            return qs('[data-source-items="' + selected.replace(/"/g, '\"') + '"]');
        }

        function updateCounts() {
            var group = activeItemGroup();
            var itemCount = group ? qsa('input[name="item_ids[]"]:checked:not(:disabled)', group).length : 0;
            var vendorCount = qsa('input[name="vendor_ids[]"]:checked').length;

            setText('rfqPreviewItems', String(itemCount));
            setText('rfqPreviewVendors', String(vendorCount));
            updateLinkPreview();
        }

        function updateLinkPreview() {
            var due = document.getElementById('rfqDueDate');
            var deadline = document.getElementById('rfqPreviewDeadline');
            var recipients = document.getElementById('rfqRecipientList');

            if (deadline) {
                deadline.textContent = due && due.value ? due.value : '-';
            }

            if (!recipients) {
                return;
            }

            var selected = qsa('input[name="vendor_ids[]"]:checked');
            if (!selected.length) {
                recipients.innerHTML = '<div class="rfq-empty"><strong>No vendor selected</strong><span>Select vendors to preview recipients.</span></div>';
                return;
            }

            recipients.innerHTML = selected.map(function(input) {
                var row = input.closest('[data-vendor-name]');
                var name = row ? row.getAttribute('data-vendor-name') || '-' : '-';
                var email = row ? row.getAttribute('data-vendor-email') || '-' : '-';
                var dueText = due && due.value ? due.value : '-';

                return '<div class="rfq-recipient"><b>' + escapeHtml(name) + '</b><span>' + escapeHtml(email) + ' · Deadline: ' + escapeHtml(dueText) + '</span></div>';
            }).join('');
        }

        function escapeHtml(value) {
            return String(value || '').replace(/[&<>"']/g, function(ch) {
                return ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                })[ch];
            });
        }

        function showItemsForRequest() {
            var select = document.getElementById('rfqSourcingSelect');
            var selected = select ? String(select.value || '') : '';
            var empty = document.getElementById('rfqItemEmpty');
            var shown = false;

            toggleRequestSections(selected !== '');

            qsa('[data-source-items]').forEach(function(group) {
                var match = selected !== '' && group.getAttribute('data-source-items') === selected;

                group.style.display = match ? '' : 'none';

                qsa('input[name="item_ids[]"]', group).forEach(function(input) {
                    input.disabled = !match;
                });

                if (match) {
                    shown = true;
                }
            });

            if (empty) {
                empty.style.display = shown ? 'none' : '';
            }

            if (select && select.value) {
                var opt = select.options[select.selectedIndex];
                var requestNo = opt.getAttribute('data-request-no') || '-';
                var title = opt.getAttribute('data-title') || '-';

                setText('rfqPreviewNo', requestNo);
                setText('rfqPreviewPriority', opt.getAttribute('data-priority') || '-');
                setText('rfqPreviewRequired', opt.getAttribute('data-required') || '-');

                var titleInput = document.getElementById('rfqTitle');

                if (titleInput && titleInput.value.trim() === '') {
                    titleInput.value = 'RFQ for ' + requestNo + ' - ' + title;
                }
            } else {
                setText('rfqPreviewNo', '-');
                setText('rfqPreviewPriority', '-');
                setText('rfqPreviewRequired', '-');
            }

            updateCounts();
        }

        function setItemSelection(mode) {
            var group = activeItemGroup();

            if (!group) {
                return;
            }

            qsa('input[name="item_ids[]"]', group).forEach(function(input) {
                if (!input.disabled) {
                    input.checked = mode === 'all';
                }
            });

            updateCounts();
        }

        function setVendorSelection(mode) {
            qsa('input[name="vendor_ids[]"]').forEach(function(input) {
                input.checked = mode === 'all';
            });

            updateCounts();
        }

        function filterVendors() {
            var input = document.getElementById('rfqVendorSearch');
            var query = input ? String(input.value || '').toLowerCase().trim() : '';

            qsa('[data-vendor-search]').forEach(function(row) {
                var text = String(row.getAttribute('data-vendor-search') || '').toLowerCase();
                row.style.display = !query || text.indexOf(query) !== -1 ? '' : 'none';
            });
        }

        function filterHistory() {
            var input = document.getElementById('rfqHistorySearch');
            var query = input ? String(input.value || '').toLowerCase().trim() : '';

            qsa('[data-rfq-history-row]').forEach(function(row) {
                var text = String(row.getAttribute('data-search') || '').toLowerCase();
                row.style.display = !query || text.indexOf(query) !== -1 ? '' : 'none';
            });
        }

        document.addEventListener('change', function(event) {
            if (!event.target) {
                return;
            }

            if (event.target.id === 'rfqSourcingSelect') {
                showItemsForRequest();
            }

            if (event.target.name === 'item_ids[]' || event.target.name === 'vendor_ids[]' || event.target.id === 'rfqDueDate') {
                updateCounts();
            }
        });

        document.addEventListener('click', function(event) {
            var itemBtn = event.target.closest('[data-rfq-select-items]');
            var vendorBtn = event.target.closest('[data-rfq-select-vendors]');

            if (itemBtn) {
                event.preventDefault();
                setItemSelection(itemBtn.getAttribute('data-rfq-select-items'));
            }

            if (vendorBtn) {
                event.preventDefault();
                setVendorSelection(vendorBtn.getAttribute('data-rfq-select-vendors'));
            }
        });

        document.addEventListener('input', function(event) {
            if (!event.target) {
                return;
            }

            if (event.target.id === 'rfqVendorSearch') {
                filterVendors();
            }

            if (event.target.id === 'rfqHistorySearch') {
                filterHistory();
            }

            if (event.target.id === 'rfqDueDate') {
                updateLinkPreview();
            }
        });


        function rfqFormMessage(form, type, text) {
            var box = form ? form.querySelector('[data-form-msg]') : null;

            if (box) {
                box.className = 'proc-message rfq-message ' + type + ' show';
                box.textContent = text || '';
                return;
            }

            showRfqToast(text, type);
        }

        function showRfqToast(message, type) {
            var host = document.getElementById('procSoftToastHost');
            if (!host) {
                host = document.createElement('div');
                host.id = 'procSoftToastHost';
                host.style.cssText = 'position:fixed;top:18px;right:18px;z-index:99999;display:grid;gap:8px;width:min(360px,calc(100vw - 28px));pointer-events:none;';
                document.body.appendChild(host);
            }
            var el = document.createElement('div');
            var bg = '#0f172a';
            if (type === 'error' || type === 'danger') bg = '#b91c1c';
            else if (type === 'success') bg = '#047857';
            el.style.cssText = 'background:' + bg + ';color:#fff;border-radius:10px;padding:10px 12px;font:600 12.5px/1.4 Outfit,system-ui,sans-serif;box-shadow:0 10px 30px rgba(15,23,42,.18);';
            el.textContent = String(message || '');
            host.appendChild(el);
            setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3200);
        }

        function setSubmitBusy(form, busy) {
            var btn = form ? form.querySelector('button[type="submit"]') : null;

            if (!btn) {
                return;
            }

            if (busy) {
                btn.setAttribute('data-original-text', btn.innerHTML);
                btn.disabled = true;
                btn.innerHTML = 'Sending...';
                return;
            }

            btn.disabled = false;

            if (btn.hasAttribute('data-original-text')) {
                btn.innerHTML = btn.getAttribute('data-original-text');
                btn.removeAttribute('data-original-text');
            }
        }

        function postRfqForm(form) {
            var url = window.PROC_RFQ_CREATE_URL || window.PROCUREMENT_RFQ_CREATE_URL || '';

            if (!url) {
                rfqFormMessage(form, 'error', 'RFQ create URL is missing.');
                return;
            }

            setSubmitBusy(form, true);
            rfqFormMessage(form, 'info', 'Creating RFQ and generating vendor links...');

            fetch(url, {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function(response) {
                return response.text().then(function(text) {
                    var json;

                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status + ': ' + text.substring(0, 220));
                    }

                    try {
                        json = JSON.parse(text);
                    } catch (e) {
                        throw new Error('Invalid JSON response: ' + text.substring(0, 220));
                    }

                    return json;
                });
            }).then(function(json) {
                rfqFormMessage(form, json.success ? 'success' : 'error', json.message || 'RFQ response received.');

                if (json.success) {
                    setTimeout(function() {
                        if (window.procurementLoadPage) {
                            window.procurementLoadPage('rfq');
                        } else {
                            window.location.reload();
                        }
                    }, 650);
                    return;
                }

                setSubmitBusy(form, false);
            }).catch(function(error) {
                rfqFormMessage(form, 'error', error.message || 'RFQ creation failed.');
                setSubmitBusy(form, false);
            });
        }

        document.addEventListener('submit', function(event) {
            var form = event.target;

            if (!form || !form.matches('[data-proc-rfq-form]')) {
                return;
            }

            if (event.defaultPrevented) {
                return;
            }

            var request = document.getElementById('rfqSourcingSelect');
            var group = activeItemGroup();
            var selectedItems = group ? qsa('input[name="item_ids[]"]:checked:not(:disabled)', group).length : 0;
            var selectedVendors = qsa('input[name="vendor_ids[]"]:checked').length;

            if (!request || request.value === '') {
                event.preventDefault();
                rfqFormMessage(form, 'error', 'Please select a sourcing request.');
                return;
            }

            if (selectedItems <= 0) {
                event.preventDefault();
                rfqFormMessage(form, 'error', 'Please select at least one item.');
                return;
            }

            if (selectedVendors <= 0) {
                event.preventDefault();
                rfqFormMessage(form, 'error', 'Please select at least one vendor.');
                return;
            }

            event.preventDefault();
            postRfqForm(form);
        });

        document.addEventListener('click', function(event) {
            var btn = event.target && event.target.closest ? event.target.closest('.rfq-resend-mail-btn') : null;
            if (!btn) {
                return;
            }
            var rfqVendorId = btn.getAttribute('data-rfq-vendor-id');
            if (!rfqVendorId) {
                return;
            }
            var resendUrl = window.PROC_RFQ_RESEND_MAIL_URL || '';
            if (!resendUrl) {
                showRfqToast('RFQ resend URL is not configured.', 'error');
                return;
            }
            var authQuery = '';
            try {
                var params = new URLSearchParams(window.location.search || '');
                var locBrand = params.get('brand_id');
                var auth = window.PROCUREMENT_AUTH_QUERY || {};
                Object.keys(auth).forEach(function(key) {
                    if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '') {
                        params.set(key, String(auth[key]));
                    }
                });
                // Prefer the brand currently shown in the browser URL.
                if (locBrand) {
                    params.set('brand_id', String(locBrand));
                }
                var serialized = params.toString();
                authQuery = serialized ? '?' + serialized : '';
            } catch (e) {
                authQuery = window.location.search || '';
            }
            event.preventDefault();
            btn.disabled = true;
            fetch(resendUrl.replace(/\/$/, '') + '/' + encodeURIComponent(rfqVendorId) + authQuery, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            }).then(function(response) {
                return response.text().then(function(text) {
                    try {
                        return JSON.parse(text);
                    } catch (e) {
                        throw new Error(text ? String(text).substring(0, 180) : 'Invalid server response');
                    }
                });
            }).then(function(json) {
                if (json && json.success) {
                    showRfqToast(json.message || 'RFQ email sent successfully.', 'success');
                    if (window.procurementLoadPage) {
                        window.procurementLoadPage('rfq');
                    } else {
                        window.location.reload();
                    }
                    return;
                }
                showRfqToast((json && json.message) ? json.message : 'RFQ email could not be sent.', 'error');
                btn.disabled = false;
            }).catch(function(error) {
                showRfqToast(error.message || 'RFQ email could not be sent.', 'error');
                btn.disabled = false;
            });
        });

        showItemsForRequest();
        updateCounts();
    }());
</script>